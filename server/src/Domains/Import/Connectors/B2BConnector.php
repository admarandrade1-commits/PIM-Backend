<?php

declare(strict_types=1);

namespace Domains\Import\Connectors;

use Domains\Import\DTOs\NormalizedOffer;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class B2BConnector implements ConnectorInterface
{
    private const COLUMN_MAP = [
        'sku'         => 'sku',
        'price'       => 'price',
        'stock'       => 'qty',
        'description' => 'description',
        'image'       => 'images',
        'stock2'      => 'qty_2',
    ];

    private string $url;

    public function __construct(array $config)
    {
        $this->url = $config['url']
            ?? throw new \InvalidArgumentException('[b2b] Falta url en api_config');
    }

    public function getSupplierCode(): string
    {
        return 'b2b';
    }

    /** @return NormalizedOffer[] */
    public function fetch(): array
    {
        $tmpFile = $this->download();

        try {
            return $this->parseCsv($tmpFile);
        } finally {
            @unlink($tmpFile);
        }
    }

    private function download(): string
    {
        $response = Http::withOptions(['stream' => true])
            ->timeout(180)
            ->retry(2, 3000)
            ->get($this->url);

        $response->throw();

        $body = $response->body();

        if (! mb_check_encoding($body, 'UTF-8')) {
            $body = mb_convert_encoding($body, 'UTF-8', 'ISO-8859-1');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'b2b_');
        file_put_contents($tmpFile, $body);

        return $tmpFile;
    }

    private function parseCsv(string $filePath): array
    {
        $handle = fopen($filePath, 'r');

        if ($handle === false) {
            throw new \RuntimeException("[b2b] No se pudo abrir: {$filePath}");
        }

        // Strip BOM
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $headerRow = fgetcsv($handle, 0, '|', '"');

        if ($headerRow === false || empty($headerRow)) {
            fclose($handle);
            throw new \RuntimeException('[b2b] CSV vacío o sin cabecera');
        }

        $headers  = array_map('trim', $headerRow);
        $colIndex = array_flip($headers);

        $required = [self::COLUMN_MAP['sku'], self::COLUMN_MAP['price']];
        $missing  = array_diff($required, $headers);

        if ($missing !== []) {
            fclose($handle);
            throw new \RuntimeException('[b2b] Columnas faltantes: ' . implode(', ', $missing));
        }

        $offers = [];
        $rowNum = 1;

        while (($row = fgetcsv($handle, 0, '|', '"')) !== false) {
            $rowNum++;

            if (empty(array_filter($row, fn($v) => trim((string) $v) !== ''))) {
                continue;
            }

            try {
                $offer = $this->parseRow($row, $colIndex);
                if ($offer !== null) {
                    $offers[] = $offer;
                }
            } catch (\Throwable $e) {
                Log::channel('import')->warning("[b2b] Fila {$rowNum} saltada: {$e->getMessage()}");
            }
        }

        fclose($handle);

        return $offers;
    }

    private function parseRow(array $row, array $colIndex): ?NormalizedOffer
    {
        $get = fn(string $key): string => isset(self::COLUMN_MAP[$key], $colIndex[self::COLUMN_MAP[$key]])
            ? trim((string) ($row[$colIndex[self::COLUMN_MAP[$key]]] ?? ''))
            : '';

        $sku = $get('sku');
        if ($sku === '') {
            return null;
        }

        $cost = (float) $get('price');
        if ($cost <= 0) {
            return null;
        }

        $qty1  = (int) $get('stock');
        $qty2  = (int) $get('stock2');
        $stock = max(0, $qty1 + $qty2);

        // Suporte a múltiplas imagens separadas por vírgula
        $imageRaw  = $get('image');
        $imageUrls = [];
        if ($imageRaw !== '') {
            $imageUrls = array_values(array_filter(
                array_map('trim', explode(',', $imageRaw)),
                fn($u) => $u !== ''
            ));
        }

        $firstImage = $imageUrls[0] ?? null;

        return new NormalizedOffer(
            supplierSku:  $sku,
            barcode:      $sku,
            cost:         $cost,
            stock:        $stock,
            price:        null,
            currency:     'EUR',
            deliveryDays: null,
            url:          null,
            name:         $sku,
            brand:        null,
            category:     null,
            imageUrl:     $firstImage,
            imageUrls:    $imageUrls,
            groupKey:     null,
            variantLabel: null,
        );
    }
}
