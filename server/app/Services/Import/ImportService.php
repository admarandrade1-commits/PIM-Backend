<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\DTOs\Import\ImportResultDTO;
use App\Models\Brand;
use App\Models\CategoryTranslation;
use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\SupplierOffer;
use App\Models\Variant;
use App\Services\Product\SlugService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ImportService
{
    private const REQUIRED_TARGETS = ['sku', 'name', 'costPrice', 'stock', 'brand'];

    public function __construct(
        private readonly CsvParser $csvParser,
        private readonly SlugService $slugService,
    ) {}

    public function import(
        string $filePath,
        int $supplierId,
        array $mappings,
        string $locale
    ): ImportResultDTO {
        $mappingMap = [];
        foreach ($mappings as $m) {
            $mappingMap[$m['targetField']] = $m['sourceField'];
        }

        $missingTargets = array_diff(self::REQUIRED_TARGETS, array_keys($mappingMap));
        if (!empty($missingTargets)) {
            throw new \InvalidArgumentException(
                'Faltan mappings obligatorios: ' . implode(', ', array_values($missingTargets))
            );
        }

        $sourceColumns = array_values($mappingMap);
        ['headers' => $headers, 'handle' => $handle] = $this->csvParser->parse($filePath, $sourceColumns);

        $imported = 0;
        $updated  = 0;
        $skipped  = 0;
        $errors   = [];
        $rowNum   = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;

            if (empty(array_filter($row, fn($v) => trim($v) !== ''))) {
                $skipped++;
                continue;
            }

            $rowData = [];
            foreach ($headers as $i => $header) {
                $rowData[$header] = isset($row[$i]) ? trim($row[$i]) : '';
            }

            $getValue = fn(string $target): string =>
                isset($mappingMap[$target]) ? ($rowData[$mappingMap[$target]] ?? '') : '';

            try {
                $wasNew = $this->processRow($getValue, $supplierId, $locale);
                if ($wasNew) {
                    $imported++;
                } else {
                    $updated++;
                }
            } catch (\Throwable $e) {
                $errors[] = ['row' => $rowNum, 'message' => $e->getMessage()];
            }
        }

        fclose($handle);

        return new ImportResultDTO($imported, $updated, $skipped, $errors);
    }

    private function processRow(callable $getValue, int $supplierId, string $locale): bool
    {
        $sku       = $getValue('sku');
        $name      = $getValue('name');
        $costRaw   = $getValue('costPrice');
        $stockRaw  = $getValue('stock');
        $brandName = $getValue('brand');

        $this->validateRowFields($sku, $name, $costRaw, $stockRaw, $brandName);

        $cost         = (float) $costRaw;
        $stock        = (int) $stockRaw;
        $salePriceRaw = $getValue('salePrice');
        $salePrice    = is_numeric($salePriceRaw) ? (float) $salePriceRaw : null;
        $ean          = $getValue('ean') ?: null;
        $categoryName = $getValue('category') ?: null;

        $wasNew = false;

        DB::transaction(function () use (
            $sku, $name, $cost, $stock, $brandName,
            $salePrice, $ean, $categoryName,
            $supplierId, $locale,
            &$wasNew
        ): void {
            $brand   = $this->findOrCreateBrand($brandName);
            $product = $this->upsertProduct($sku, $brand->id, $wasNew);

            $this->upsertProductTranslation($product->id, $locale, $name);

            $variant = $this->upsertVariant($product->id, $sku, $ean);

            SupplierOffer::updateOrCreate(
                ['variant_id' => $variant->id, 'supplier_id' => $supplierId],
                [
                    'cost'       => $cost,
                    'price'      => $salePrice,
                    'stock'      => $stock,
                    'is_winner'  => false,
                    'fetched_at' => now(),
                ]
            );

            if ($categoryName !== null) {
                $this->associateCategory($product->id, $categoryName, $locale);
            }
        });

        return $wasNew;
    }

    private function validateRowFields(
        string $sku,
        string $name,
        string $costRaw,
        string $stockRaw,
        string $brandName
    ): void {
        if ($sku === '') {
            throw new \InvalidArgumentException('SKU vacío');
        }
        if ($name === '') {
            throw new \InvalidArgumentException('Nombre vacío');
        }
        if (!is_numeric($costRaw)) {
            throw new \InvalidArgumentException("costPrice inválido: '{$costRaw}'");
        }
        if (!is_numeric($stockRaw)) {
            throw new \InvalidArgumentException("stock inválido: '{$stockRaw}'");
        }
        if ($brandName === '') {
            throw new \InvalidArgumentException('Marca vacía');
        }
    }

    private function findOrCreateBrand(string $name): Brand
    {
        return Brand::whereRaw('LOWER(name) = ?', [strtolower($name)])->first()
            ?? Brand::create([
                'name'      => $name,
                'slug'      => $this->slugService->uniqueSlug('brands', Str::slug($name)),
                'is_active' => true,
            ]);
    }

    private function upsertProduct(string $sku, int $brandId, bool &$wasNew): Product
    {
        $product = Product::where('sku', $sku)->first();

        if ($product === null) {
            $wasNew = true;
            return Product::create([
                'sku'          => $sku,
                'brand_id'     => $brandId,
                'status'       => 'draft',
                'pricing_mode' => 'auto',
                'attributes'   => [],
            ]);
        }

        Product::where('sku', $sku)->update(['brand_id' => $brandId]);
        return $product->fresh();
    }

    private function upsertProductTranslation(int $productId, string $locale, string $name): void
    {
        $exists = ProductTranslation::where('product_id', $productId)
            ->where('locale', $locale)
            ->exists();

        if ($exists) {
            ProductTranslation::where('product_id', $productId)
                ->where('locale', $locale)
                ->update(['name' => $name]);
            return;
        }

        $slug = $this->slugService->uniqueSlug(
            'product_translations',
            Str::slug($name) . '-' . $productId,
            'slug',
            ['locale' => $locale]
        );

        DB::table('product_translations')->insert([
            'product_id' => $productId,
            'locale'     => $locale,
            'name'       => $name,
            'slug'       => $slug,
        ]);
    }

    private function upsertVariant(int $productId, string $sku, ?string $ean): Variant
    {
        $variant = Variant::where('sku', $sku)->first();

        if ($variant === null) {
            return Variant::create([
                'product_id' => $productId,
                'sku'        => $sku,
                'barcode'    => $ean,
                'status'     => 'active',
            ]);
        }

        if ($ean !== null) {
            Variant::where('sku', $sku)->update(['barcode' => $ean]);
            return $variant->fresh();
        }

        return $variant;
    }

    private function associateCategory(int $productId, string $categoryName, string $locale): void
    {
        $translation = CategoryTranslation::whereRaw('LOWER(name) = ?', [strtolower($categoryName)])
            ->where('locale', $locale)
            ->first()
            ?? CategoryTranslation::whereRaw('LOWER(name) = ?', [strtolower($categoryName)])->first();

        if ($translation === null) {
            return;
        }

        $categoryId = $translation->category_id;

        $alreadyLinked = DB::table('product_categories')
            ->where('product_id', $productId)
            ->where('category_id', $categoryId)
            ->exists();

        if ($alreadyLinked) {
            return;
        }

        $hasPrimary = DB::table('product_categories')
            ->where('product_id', $productId)
            ->where('is_primary', true)
            ->exists();

        DB::table('product_categories')->insert([
            'product_id'  => $productId,
            'category_id' => $categoryId,
            'is_primary'  => !$hasPrimary,
        ]);
    }
}
