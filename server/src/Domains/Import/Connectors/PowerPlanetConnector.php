<?php

declare(strict_types=1);

namespace Domains\Import\Connectors;

use Domains\Import\DTOs\NormalizedOffer;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class PowerPlanetConnector implements ConnectorInterface
{
    private const COLUMN_MAP = [
        'productId' => 'productId',
        'sku'       => 'sku',
        'name'      => 'productName',
        'color'     => 'color',
        'imageUrl'  => 'image',
        'brand'     => 'brand',
        'category'  => 'category',
        'ean'       => 'EAN',
        'mpn'       => 'MPN',
        'cost'      => 'pvd',
        'canon'     => 'canon',
        'stock'     => 'stock',
        'inTransit' => 'inTransit',
        'url'       => 'url',
    ];

    private string $url;

    public function __construct(array $config)
    {
        $this->url = $config['url']
            ?? throw new \InvalidArgumentException('[powerplanet] Falta url en api_config');
    }

    public function getSupplierCode(): string
    {
        return 'powerplanet';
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

        $tmpFile = tempnam(sys_get_temp_dir(), 'powerplanet_');
        file_put_contents($tmpFile, $body);

        return $tmpFile;
    }

    private function parseCsv(string $filePath): array
    {
        $handle = fopen($filePath, 'r');

        if ($handle === false) {
            throw new \RuntimeException("[powerplanet] No se pudo abrir: {$filePath}");
        }

        // Strip BOM (UTF-8 BOM: EF BB BF)
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $headerRow = fgetcsv($handle, 0, ';', '"');

        if ($headerRow === false || empty($headerRow)) {
            fclose($handle);
            throw new \RuntimeException('[powerplanet] CSV vacío o sin cabecera');
        }

        $headers = array_map('trim', $headerRow);
        $colIndex = array_flip($headers);

        $required = [
            self::COLUMN_MAP['sku'],
            self::COLUMN_MAP['name'],
            self::COLUMN_MAP['cost'],
        ];
        $missing = array_diff($required, $headers);

        if ($missing !== []) {
            fclose($handle);
            throw new \RuntimeException(
                '[powerplanet] Columnas faltantes: ' . implode(', ', $missing)
            );
        }

        $offers = [];
        $rowNum = 1;

        while (($row = fgetcsv($handle, 0, ';', '"')) !== false) {
            $rowNum++;

            if (empty(array_filter($row, fn ($v) => trim((string) $v) !== ''))) {
                continue;
            }

            try {
                $offer = $this->parseRow($row, $colIndex);

                if ($offer !== null) {
                    $offers[] = $offer;
                }
            } catch (\Throwable $e) {
                Log::channel('import')->warning("[powerplanet] Fila {$rowNum} saltada: {$e->getMessage()}");
            }
        }

        fclose($handle);

        return $offers;
    }

    private function parseRow(array $row, array $colIndex): ?NormalizedOffer
    {
        $get = fn (string $key): string => isset(self::COLUMN_MAP[$key], $colIndex[self::COLUMN_MAP[$key]])
            ? trim((string) ($row[$colIndex[self::COLUMN_MAP[$key]]] ?? ''))
            : '';

        $sku = $get('sku');
        if ($sku === '') {
            return null;
        }

        $costRaw = $get('cost');
        $cost = $this->parseDecimal($costRaw);

        if ($cost <= 0) {
            return null;
        }

        $barcode = $this->parseEan($get('ean'));

        $stockRaw = $get('stock');
        $stock = is_numeric($stockRaw) ? max(0, (int) $stockRaw) : 0;

        $rawName = $get('name') ?: null;
        $brand = $get('brand') ?: null;
        $category = $get('category') ?: null;
        $imageUrl = $get('imageUrl') ?: null;
        $color = $get('color');

        // Si hay color → es una variante de color dentro de un producto base
        $variantLabel = $color !== '' ? $color : null;
        $groupKey = ($brand !== null && $rawName !== null)
            ? Str::slug($brand) . ':' . Str::slug($rawName)
            : null;

        return new NormalizedOffer(
            supplierSku: $sku,
            barcode: $barcode,
            cost: $cost,
            stock: $stock,
            name: $rawName,
            brand: $brand,
            category: $category,
            imageUrl: $imageUrl,
            weightKg: null,
            currency: 'EUR',
            groupKey: $groupKey,
            variantLabel: $variantLabel,
        );
    }

    private function parseDecimal(string $value): float
    {
        $value = trim($value);

        if ($value === '') {
            return 0.0;
        }

        // PowerPlanet usa punto como separador decimal (ej: "1.70", "64.95")
        return (float) $value;
    }

    private function parseEan(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        if (preg_match('/^[\d,]+E\+\d+$/i', $value)) {
            $value = str_replace(',', '.', $value);
            $number = (float) $value;
            $ean = number_format($number, 0, '', '');

            return strlen($ean) >= 8 ? $ean : null;
        }

        $clean = str_replace([',', '.', ' '], '', $value);

        if (is_numeric($clean) && strlen($clean) >= 8) {
            return $clean;
        }

        return null;
    }
}
