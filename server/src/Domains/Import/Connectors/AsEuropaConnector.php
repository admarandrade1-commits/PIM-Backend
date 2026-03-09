<?php

declare(strict_types=1);

namespace Domains\Import\Connectors;

use Domains\Import\DTOs\NormalizedOffer;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AsEuropaConnector implements ConnectorInterface
{
    private const COLUMN_MAP = [
        'refFabricante' => 'REF_FABRICANTE',
        'codInterno'    => 'COD_INTERNO',
        'name'          => 'NOMBRE',
        'ean'           => 'EAN',
        'brand'         => 'FABRICANTE',
        'category'      => 'FAMILIA',
        'subcategory'   => 'SUBFAMILIA',
        'costWithCanon' => 'PRECIO+CANON',
        'stock'         => 'STOCK',
        'weight'        => 'PESO',
        'imageUrl'      => 'FOTO',
    ];

    private string $url;

    public function __construct(array $config)
    {
        $this->url = $config['url']
            ?? throw new \InvalidArgumentException('[aseuropa] Falta url en api_config');
    }

    public function getSupplierCode(): string
    {
        return 'aseuropa';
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

        // AsEuropa envía el CSV en ISO-8859-1 (Latin-1); PostgreSQL exige UTF-8
        if (! mb_check_encoding($body, 'UTF-8')) {
            $body = mb_convert_encoding($body, 'UTF-8', 'ISO-8859-1');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'aseuropa_');
        file_put_contents($tmpFile, $body);

        return $tmpFile;
    }

   private function parseCsv(string $filePath): array
{
    $handle = fopen($filePath, 'r');

    if ($handle === false) {
        throw new \RuntimeException("[aseuropa] No se pudo abrir: {$filePath}");
    }

    // Saltar el BOM si existe
    $bom = fread($handle, 3);
    if ($bom !== "\xEF\xBB\xBF") {
        rewind($handle);
    }

    $headerRow = fgetcsv($handle, 0, ";", '"');

    if ($headerRow === false || empty($headerRow)) {
        fclose($handle);
        throw new \RuntimeException('[aseuropa] CSV vacío o sin cabecera');
    }

    // Limpiar espacios en blanco de cada cabecera
    $headers = array_map('trim', $headerRow);
    $colIndex = array_flip($headers);

    $required = [
        self::COLUMN_MAP['name'],
        self::COLUMN_MAP['costWithCanon'],
        self::COLUMN_MAP['brand'],
    ];
    $missing = array_diff($required, $headers);

    if ($missing !== []) {
        fclose($handle);
        throw new \RuntimeException(
            '[aseuropa] Columnas faltantes: ' . implode(', ', $missing)
        );
    }

    $offers = [];
    $rowNum = 1;

    while (($row = fgetcsv($handle, 0, ";", '"')) !== false) {
        $rowNum++;

        // Saltar filas vacías
        if (empty(array_filter($row, fn ($v) => trim((string) $v) !== ''))) {
            continue;
        }

        try {
            $offer = $this->parseRow($row, $colIndex);

            if ($offer !== null) {
                $offers[] = $offer;
            }
        } catch (\Throwable $e) {
            Log::channel('import')->warning("[aseuropa] Fila {$rowNum} saltada: {$e->getMessage()}");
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

        $ref = $get('refFabricante');
        $cod = $get('codInterno');
        $sku = $ref !== '' ? $ref : $cod;

        if ($sku === '') {
            return null;
        }

        $costRaw = $get('costWithCanon');
        $cost = $this->parseEuropeanDecimal($costRaw);

        if ($cost <= 0) {
            return null;
        }

        $barcode = $this->parseEan($get('ean'));

        $stockRaw = $get('stock');
        $stock = is_numeric($stockRaw) ? max(0, (int) $stockRaw) : 0;

        $weightRaw = $get('weight');
        $weightKg = $weightRaw !== '' ? $this->parseEuropeanDecimal($weightRaw) : null;
        $weightKg = ($weightKg !== null && $weightKg <= 0) ? null : $weightKg;

        $name = $get('name') ?: null;
        $brand = $get('brand') ?: null;
        $category = $get('category') ?: null;
        $subcategory = $get('subcategory') ?: null;
        $imageUrl = $get('imageUrl') ?: null;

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

        if (preg_match('/^(\d+),0,(\d+)$/', $value, $m)) {
            return (float) "{$m[1]}.{$m[2]}";
        }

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
