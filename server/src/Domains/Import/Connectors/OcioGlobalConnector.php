<?php

declare(strict_types=1);

namespace Domains\Import\Connectors;

use Domains\Import\DTOs\NormalizedOffer;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;

class OcioGlobalConnector implements ConnectorInterface
{
    /**
     * Column names as they appear in the xlsx header row.
     * The stock column includes a date suffix ("Stock disponible DD-MM-YY"),
     * so it is matched by prefix at parse time instead of a fixed key.
     */
    private const COL_SKU        = 'Art.No.';
    private const COL_EAN        = 'EAN';
    private const COL_NAME       = 'Descripción';
    private const COL_CATEGORY   = 'Categoría';
    private const COL_STOCK_PFX  = 'Stock disponible';
    private const COL_PVPR       = 'PVPR';
    private const COL_NETO       = 'Neto';
    private const COL_WEIGHT     = 'GROSS WEIGHT (kgs)';
    private const COL_BRAND      = 'Manufacturer';

    private string $url;

    public function __construct(array $config)
    {
        $this->url = $config['url']
            ?? throw new \InvalidArgumentException('[ocioglobal] Falta url en api_config');
    }

    public function getSupplierCode(): string
    {
        return 'ocioglobal';
    }

    /** @return NormalizedOffer[] */
    public function fetch(): array
    {
        $tmpFile = $this->download();

        try {
            return $this->parseXlsx($tmpFile);
        } finally {
            @unlink($tmpFile);
        }
    }

    private function download(): string
    {
        $parsed     = parse_url($this->url);
        $encodedUrl = ($parsed['scheme'] ?? 'https') . '://'
            . ($parsed['host'] ?? '')
            . (isset($parsed['port']) ? ':' . $parsed['port'] : '')
            . implode('/', array_map('rawurlencode', explode('/', $parsed['path'] ?? '')))
            . (isset($parsed['query']) ? '?' . $parsed['query'] : '');

        $ctx = stream_context_create([
            'http' => [
                'timeout'         => 180,
                'follow_location' => 1,
                'ignore_errors'   => false,
            ],
            'ssl' => [
                'verify_peer'      => true,
                'verify_peer_name' => true,
            ],
        ]);

        $body = file_get_contents($encodedUrl, false, $ctx);

        if ($body === false) {
            throw new \RuntimeException('[ocioglobal] Error al descargar el fichero xlsx');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'ocioglobal_') . '.xlsx';
        file_put_contents($tmpFile, $body);

        return $tmpFile;
    }

    private function parseXlsx(string $filePath): array
    {
        $reader = IOFactory::createReader('Xlsx');
        $reader->setReadDataOnly(true);

        $spreadsheet = $reader->load($filePath);
        $sheet       = $spreadsheet->getActiveSheet();

        $rows = $sheet->toArray(null, true, true, false);

        if (empty($rows)) {
            throw new \RuntimeException('[ocioglobal] Hoja de cálculo vacía');
        }

        // First row is the header
        $headerRow = array_map(fn ($v) => trim((string) ($v ?? '')), $rows[0]);
        $colIndex  = $this->buildColumnIndex($headerRow);

        $offers  = [];
        $rowNum  = 1;

        foreach (array_slice($rows, 1) as $row) {
            $rowNum++;

            // Skip completely empty rows
            if (empty(array_filter($row, fn ($v) => trim((string) ($v ?? '')) !== ''))) {
                continue;
            }

            try {
                $offer = $this->parseRow($row, $colIndex);

                if ($offer !== null) {
                    $offers[] = $offer;
                }
            } catch (\Throwable $e) {
                Log::channel('import')->warning("[ocioglobal] Fila {$rowNum} saltada: {$e->getMessage()}");
            }
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return $offers;
    }

    /**
     * Build column name → array index map.
     * The stock column is matched by prefix since it includes a date.
     */
    private function buildColumnIndex(array $headerRow): array
    {
        $index = [];

        foreach ($headerRow as $i => $name) {
            $index[$name] = $i;

            // Match "Stock disponible DD-MM-YY" dynamically
            if (str_starts_with($name, self::COL_STOCK_PFX)) {
                $index[self::COL_STOCK_PFX] = $i;
            }
        }

        $required = [self::COL_SKU, self::COL_NETO];
        $missing  = array_filter($required, fn ($col) => ! isset($index[$col]));

        if ($missing !== []) {
            throw new \RuntimeException(
                '[ocioglobal] Columnas faltantes: ' . implode(', ', $missing)
            );
        }

        return $index;
    }

    private function parseRow(array $row, array $colIndex): ?NormalizedOffer
    {
        $get = fn (string $col): string =>
            isset($colIndex[$col]) ? trim((string) ($row[$colIndex[$col]] ?? '')) : '';

        $getRaw = fn (string $col): mixed =>
            isset($colIndex[$col]) ? ($row[$colIndex[$col]] ?? null) : null;

        $sku = $get(self::COL_SKU);

        if ($sku === '') {
            return null;
        }

        // Neto comes as a native float from PhpSpreadsheet
        $costRaw = $getRaw(self::COL_NETO);
        $cost    = is_numeric($costRaw) ? (float) $costRaw : $this->parseEuropeanDecimal($get(self::COL_NETO));

        if ($cost <= 0) {
            return null;
        }

        // PVPR uses comma decimal ("39,99") or may arrive as a native float
        $pvprRaw = $getRaw(self::COL_PVPR);
        $pvpr    = match (true) {
            is_float($pvprRaw) || is_int($pvprRaw) => (float) $pvprRaw,
            is_string($pvprRaw) && $pvprRaw !== ''  => $this->parseEuropeanDecimal($pvprRaw),
            default                                 => null,
        };
        $pvpr = ($pvpr !== null && ($pvpr <= 0 || $pvpr > 99_999_999)) ? null : $pvpr;

        $barcode = $this->resolveEan($getRaw(self::COL_EAN));

        $stockRaw = $getRaw(self::COL_STOCK_PFX);
        $stock    = is_numeric($stockRaw) ? max(0, (int) $stockRaw) : 0;

        $weightRaw = $getRaw(self::COL_WEIGHT);
        $weightKg  = is_numeric($weightRaw) ? (float) $weightRaw : null;
        $weightKg  = ($weightKg !== null && $weightKg <= 0) ? null : $weightKg;

        $name     = $get(self::COL_NAME) ?: null;
        $brand    = $get(self::COL_BRAND) ?: null;
        $category = $get(self::COL_CATEGORY) ?: null;

        return new NormalizedOffer(
            supplierSku: $sku,
            barcode: $barcode,
            cost: $cost,
            stock: $stock,
            price: $pvpr,
            currency: 'EUR',
            deliveryDays: null,
            url: null,
            name: $name,
            brand: $brand,
            category: $category,
            imageUrl: null,
            weightKg: $weightKg,
            groupKey: ($brand !== null && $name !== null)
                ? Str::slug($brand) . ':' . Str::slug($name)
                : null,
            variantLabel: null,
        );
    }

    /**
     * Resolve EAN from a raw PhpSpreadsheet cell value.
     * Strings are parsed directly (preserving leading zeros).
     * Integers/floats are zero-padded to 13 digits (standard EAN-13).
     */
    private function resolveEan(mixed $raw): ?string
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        if (is_string($raw)) {
            return $this->parseEan($raw);
        }

        // Numeric cell — format as integer and pad to 13 digits if shorter
        $digits = number_format((float) $raw, 0, '', '');

        if (strlen($digits) < 8) {
            return null;
        }

        // EAN-13: pad with leading zeros if needed
        if (strlen($digits) < 13) {
            $digits = str_pad($digits, 13, '0', STR_PAD_LEFT);
        }

        return $digits;
    }

    private function parseEuropeanDecimal(string $value): float
    {
        $value = trim($value);

        if ($value === '') {
            return 0.0;
        }

        // Remove thousands separator (.) and replace decimal comma with dot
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

        // Handle scientific notation (e.g. "6.38370134720E+11")
        if (preg_match('/^[\d.]+E[+\-]\d+$/i', $value)) {
            $number = (float) $value;
            $ean    = number_format($number, 0, '', '');

            return strlen($ean) >= 8 ? $ean : null;
        }

        // Strip non-digits but preserve leading zeros
        $clean = preg_replace('/[^0-9]/', '', $value);

        if ($clean !== null && $clean !== '' && strlen($clean) >= 8) {
            return $clean;
        }

        return null;
    }
}
