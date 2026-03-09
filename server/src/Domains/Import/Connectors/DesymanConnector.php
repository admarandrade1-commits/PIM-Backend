<?php

declare(strict_types=1);

namespace Domains\Import\Connectors;

use Domains\Import\DTOs\NormalizedOffer;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DesymanConnector implements ConnectorInterface
{
    private const BASE_URL = 'https://desyman.com/module/ma_desyman/download_rate_customer?token=%s&format=CSV30';

    private const COLUMN_MAP = [
        'sku'         => 'codigo',
        'ean'         => 'ean',
        'stock'       => 'stock',
        'name'        => 'descripcion',
        'brand'       => 'marca',
        'weight'      => 'peso',
        'cost'        => 'precio',
        'category'    => 'familia',
        'subcategory' => 'grupo',
        'imageUrl'    => 'foto',
    ];

    private string $token;

    public function __construct(array $config)
    {
        $this->token = $config['token']
            ?? throw new \InvalidArgumentException('[desyman] Falta token en api_config');
    }

    public function getSupplierCode(): string
    {
        return 'desyman';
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
        $url = sprintf(self::BASE_URL, urlencode($this->token));

        $response = Http::withOptions(['stream' => true])
            ->timeout(180)
            ->retry(2, 3000)
            ->get($url);

        $response->throw();

        $body = $response->body();

        if (! mb_check_encoding($body, 'UTF-8')) {
            $body = mb_convert_encoding($body, 'UTF-8', 'ISO-8859-1');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'desyman_');
        file_put_contents($tmpFile, $body);

        return $tmpFile;
    }

    private function parseCsv(string $filePath): array
    {
        $handle = fopen($filePath, 'r');

        if ($handle === false) {
            throw new \RuntimeException("[desyman] No se pudo abrir: {$filePath}");
        }

        // Strip BOM if present
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $headerRow = fgetcsv($handle, 0, ';', '"', '\\');

        if ($headerRow === false || empty($headerRow)) {
            fclose($handle);
            throw new \RuntimeException('[desyman] CSV vacío o sin cabecera');
        }

        $headers  = array_map('trim', $headerRow);
        $colIndex = array_flip($headers);

        $required = [
            self::COLUMN_MAP['sku'],
            self::COLUMN_MAP['cost'],
            self::COLUMN_MAP['brand'],
        ];
        $missing = array_diff($required, $headers);

        if ($missing !== []) {
            fclose($handle);
            throw new \RuntimeException(
                '[desyman] Columnas faltantes: ' . implode(', ', $missing)
            );
        }

        $offers = [];
        $rowNum = 1;

        while (($row = fgetcsv($handle, 0, ';', '"', '\\')) !== false) {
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
                Log::channel('import')->warning("[desyman] Fila {$rowNum} saltada: {$e->getMessage()}");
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

        $cost = $this->parseEuropeanDecimal($get('cost'));

        if ($cost <= 0) {
            return null;
        }

        $barcode = $this->parseEan($get('ean'));

        $stockRaw = $get('stock');
        $stock    = is_numeric($stockRaw) ? max(0, (int) $stockRaw) : 0;

        $weightRaw = $get('weight');
        $weightKg  = $weightRaw !== '' ? $this->parseEuropeanDecimal($weightRaw) : null;
        $weightKg  = ($weightKg !== null && $weightKg <= 0) ? null : $weightKg;

        $name        = $get('name') ?: null;
        $brand       = $get('brand') ?: null;
        $category    = $get('category') ?: null;
        $subcategory = $get('subcategory') ?: null;
        $imageUrl    = $get('imageUrl') ?: null;

        return new NormalizedOffer(
            supplierSku: $sku,
            barcode: $barcode,
            cost: $cost,
            stock: $stock,
            name: $name,
            brand: $brand,
            category: $category,
            subcategory: $subcategory,
            imageUrl: $imageUrl,
            weightKg: $weightKg,
            currency: 'EUR',
            groupKey: ($brand !== null && $name !== null)
                ? Str::slug($brand) . ':' . Str::slug($name)
                : null,
            variantLabel: null,
        );
    }

    private function parseEuropeanDecimal(string $value): float
    {
        $value = trim($value);

        if ($value === '') {
            return 0.0;
        }

        // Handle edge case: "1,0,23" (malformed) → ignore
        if (preg_match('/^(\d+),0,(\d+)$/', $value, $m)) {
            return (float) "{$m[1]}.{$m[2]}";
        }

        // European: 1.234,56 → 1234.56
        $value = str_replace('.', '', $value);
        $value = str_replace(',', '.', $value);

        return (float) $value;
    }

    private function parseEan(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        // Scientific notation: 1,23E+12
        if (preg_match('/^[\d,]+E\+\d+$/i', $value)) {
            $value  = str_replace(',', '.', $value);
            $number = (float) $value;
            $ean    = number_format($number, 0, '', '');

            return strlen($ean) >= 8 ? $ean : null;
        }

        $clean = str_replace([',', '.', ' '], '', $value);

        if (is_numeric($clean) && strlen($clean) >= 8) {
            return $clean;
        }

        return null;
    }
}
