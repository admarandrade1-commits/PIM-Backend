<?php

declare(strict_types=1);

namespace Domains\Import\Connectors;

use Domains\Import\DTOs\NormalizedOffer;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DepauConnector implements ConnectorInterface
{
    private const COLUMN_MAP = [
        'sku' => 'Codigo',
        'name' => 'Articulo',
        'costWithCanon' => 'Precio con canon',
        'pvpWithCanon' => 'Precio PuntoD con canon (IVA Incluido)',
        'stock' => 'Stock',
        'ean13' => 'EAN13',
        'ean' => 'EAN',
        'image' => 'Imagen',
        'brand' => 'Fabricante',
        'category' => 'Nombre Grupo Familia Ventas',
        'weight' => 'Peso',
        'deliveryDays' => 'Tiempo estimado de entrega (dias)',
        'status' => 'Estado',
        'dropshipping' => 'Dropshipping Permitido',
    ];

    private string $url;

    public function __construct(array $config)
    {
        $this->url = $config['url']
            ?? throw new \InvalidArgumentException('[depau] Falta url en api_config');
    }

    public function getSupplierCode(): string
    {
        return 'depau';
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

        // Depau envía el CSV en ISO-8859-1 (Latin-1); PostgreSQL exige UTF-8
        if (! mb_check_encoding($body, 'UTF-8')) {
            $body = mb_convert_encoding($body, 'UTF-8', 'ISO-8859-1');
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'depau_');
        file_put_contents($tmpFile, $body);

        return $tmpFile;
    }

    private function parseCsv(string $filePath): array
    {
        $handle = fopen($filePath, 'r');

        if ($handle === false) {
            throw new \RuntimeException("[depau] No se pudo abrir: {$filePath}");
        }

        // Strip BOM
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $headerRow = fgetcsv($handle, 0, "\t");

        if ($headerRow === false || empty($headerRow)) {
            fclose($handle);
            throw new \RuntimeException('[depau] CSV vacío o sin cabecera');
        }

        $headers = array_map('trim', $headerRow);
        $colIndex = array_flip($headers);

        // Verificar columnas requeridas
        $required = [self::COLUMN_MAP['sku'], self::COLUMN_MAP['name'], self::COLUMN_MAP['costWithCanon']];
        $missing = array_diff($required, $headers);

        if ($missing !== []) {
            fclose($handle);
            throw new \RuntimeException(
                '[depau] Columnas faltantes: '.implode(', ', $missing)
            );
        }

        $offers = [];
        $rowNum = 1;

        while (($row = fgetcsv($handle, 0, "\t")) !== false) {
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
                Log::channel('import')->warning("[depau] Fila {$rowNum} saltada: {$e->getMessage()}");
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

        $costRaw = $get('costWithCanon');
        $cost = $this->parseEuropeanDecimal($costRaw);

        if ($cost <= 0) {
            return null;
        }

        $barcode = $this->parseEan($get('ean13'));
        if ($barcode === null) {
            $barcode = $this->parseEan($get('ean'));
        }

        $stockRaw = $get('stock');
        $stock = is_numeric($stockRaw) ? max(0, (int) $stockRaw) : 0;

        $pvpRaw = $get('pvpWithCanon');
        $pvp = $pvpRaw !== '' ? $this->parseEuropeanDecimal($pvpRaw) : null;
        $pvp = ($pvp !== null && $pvp <= 0) ? null : $pvp;

        $deliveryRaw = $get('deliveryDays');
        $deliveryDays = is_numeric($deliveryRaw) ? (int) $deliveryRaw : null;

        $weightRaw = $get('weight');
        $weightKg = $weightRaw !== '' ? $this->parseEuropeanDecimal($weightRaw) : null;
        $weightKg = ($weightKg !== null && $weightKg <= 0) ? null : $weightKg;

        $rawName = $get('name') ?: null;
        $brand = $get('brand') ?: null;
        $category = $get('category') ?: null;
        $imageUrl = $get('image') ?: null;

        [$baseName, $variantLabel] = $this->splitVariantName($rawName);
        $groupKey = ($brand !== null && $baseName !== null)
            ? Str::slug($brand) . ':' . Str::slug($baseName)
            : null;

        return new NormalizedOffer(
            supplierSku: $sku,
            barcode: $barcode,
            cost: $cost,
            stock: $stock,
            price: $pvp,
            currency: 'EUR',
            deliveryDays: $deliveryDays,
            url: null,
            name: $baseName ?? $rawName,
            brand: $brand,
            category: $category,
            imageUrl: $imageUrl,
            weightKg: $weightKg,
            groupKey: $groupKey,
            variantLabel: $variantLabel,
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

    /** @return array{0: string|null, 1: string|null} [baseName, variantLabel] */
    private function splitVariantName(?string $name): array
    {
        if ($name === null) {
            return [null, null];
        }

        $pos = strrpos($name, '/');

        if ($pos === false) {
            return [$name, null];
        }

        $base  = trim(substr($name, 0, $pos));
        $label = trim(substr($name, $pos + 1));

        return $label !== '' ? [$base, $label] : [$name, null];
    }
}
