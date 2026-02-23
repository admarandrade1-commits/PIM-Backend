<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\SupplierOffer;
use App\Models\Supplier;
use App\Models\Variant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportController extends Controller
{
    private const REQUIRED_TARGETS = ['sku', 'name', 'costPrice', 'stock', 'brand'];
    private const UPLOADS_DIR = 'uploads/files';

    /**
     * POST /api/imports/products/upload
     * Stores the CSV file in uploads/files/ and returns its filename for use in importProducts.
     */
    public function uploadCsv(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:20480',
        ]);

        $uploadsPath = public_path(self::UPLOADS_DIR);
        if (!is_dir($uploadsPath)) {
            mkdir($uploadsPath, 0755, true);
        }

        $uploaded   = $request->file('file');
        $original   = $uploaded->getClientOriginalName();
        $filename   = 'import_' . uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $original);
        $uploaded->move($uploadsPath, $filename);

        return response()->json([
            'filename' => $filename,
            'original' => $original,
            'size'     => filesize("{$uploadsPath}/{$filename}"),
        ]);
    }

    /**
     * POST /api/imports/products
     * Processes a previously uploaded CSV, inserting/updating products in the DB.
     *
     * Body (JSON):
     *   filename    - string  - name of the file inside uploads/files/
     *   supplier_id - integer - must exist in suppliers table
     *   mappings    - array   - [{sourceField, targetField}]
     *   locale      - string  - default 'es'
     */
    public function importProducts(Request $request): JsonResponse
    {
        $data = $request->validate([
            'filename'    => 'required|string',
            'supplier_id' => 'required|integer|exists:suppliers,id',
            'mappings'    => 'required|array|min:1',
            'mappings.*.sourceField' => 'required|string',
            'mappings.*.targetField' => 'required|string',
            'locale'      => 'sometimes|string|in:es,en,fr',
        ]);

        $locale     = $data['locale'] ?? 'es';
        $supplierId = (int) $data['supplier_id'];
        $filePath   = public_path(self::UPLOADS_DIR . '/' . $data['filename']);

        if (!file_exists($filePath)) {
            return response()->json(['error' => 'Archivo no encontrado: ' . $data['filename']], 404);
        }

        // Build sourceField → targetField lookup
        $mappingMap = [];
        foreach ($data['mappings'] as $m) {
            $mappingMap[$m['targetField']] = $m['sourceField'];
        }

        // Validate required targets are mapped
        $missingTargets = array_diff(self::REQUIRED_TARGETS, array_keys($mappingMap));
        if (!empty($missingTargets)) {
            return response()->json([
                'error'   => 'Faltan mappings obligatorios',
                'missing' => array_values($missingTargets),
            ], 422);
        }

        // Open CSV
        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            return response()->json(['error' => 'No se pudo abrir el archivo'], 500);
        }

        // Strip BOM if present
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        // Read header row
        $headers = fgetcsv($handle);
        if ($headers === false || empty($headers)) {
            fclose($handle);
            return response()->json(['error' => 'CSV vacío o sin cabecera'], 422);
        }
        $headers = array_map('trim', $headers);

        // Validate that all source columns exist in the CSV
        $missingColumns = [];
        foreach ($mappingMap as $targetField => $sourceField) {
            if (!in_array($sourceField, $headers, true)) {
                $missingColumns[] = $sourceField;
            }
        }
        if (!empty($missingColumns)) {
            fclose($handle);
            return response()->json([
                'error'   => 'Columnas del CSV no encontradas',
                'missing' => $missingColumns,
            ], 422);
        }

        $imported = 0;
        $updated  = 0;
        $skipped  = 0;
        $errors   = [];
        $rowNum   = 1; // header was row 0

        while (($row = fgetcsv($handle)) !== false) {
            $rowNum++;

            // Skip completely empty rows
            if (empty(array_filter($row, fn($v) => trim($v) !== ''))) {
                $skipped++;
                continue;
            }

            // Map CSV columns to an associative array
            $rowData = [];
            foreach ($headers as $i => $header) {
                $rowData[$header] = isset($row[$i]) ? trim($row[$i]) : '';
            }

            // Extract mapped values
            $getValue = function (string $target) use ($mappingMap, $rowData): string {
                $source = $mappingMap[$target] ?? null;
                return $source ? ($rowData[$source] ?? '') : '';
            };

            try {
                $sku       = $getValue('sku');
                $name      = $getValue('name');
                $costRaw   = $getValue('costPrice');
                $stockRaw  = $getValue('stock');
                $brandName = $getValue('brand');

                // Validate required fields
                if ($sku === '') {
                    throw new \RuntimeException('SKU vacío');
                }
                if ($name === '') {
                    throw new \RuntimeException('Nombre vacío');
                }
                if (!is_numeric($costRaw)) {
                    throw new \RuntimeException("costPrice inválido: '{$costRaw}'");
                }
                if (!is_numeric($stockRaw)) {
                    throw new \RuntimeException("stock inválido: '{$stockRaw}'");
                }
                if ($brandName === '') {
                    throw new \RuntimeException('Marca vacía');
                }

                $cost  = (float) $costRaw;
                $stock = (int) $stockRaw;

                // Optional fields
                $salePriceRaw = $getValue('salePrice');
                $salePrice    = is_numeric($salePriceRaw) ? (float) $salePriceRaw : null;
                $ean          = $getValue('ean') ?: null;
                $categoryName = $getValue('category') ?: null;

                DB::transaction(function () use (
                    $sku, $name, $cost, $stock, $brandName,
                    $salePrice, $ean, $categoryName,
                    $supplierId, $locale,
                    &$imported, &$updated
                ): void {
                    // 1. Brand — find or create
                    $brand = $this->findOrCreateBrand($brandName);

                    // 2. Product — find or create by sku
                    $isNew   = false;
                    $product = Product::where('sku', $sku)->first();
                    if ($product === null) {
                        $product = Product::create([
                            'sku'          => $sku,
                            'brand_id'     => $brand->id,
                            'status'       => 'draft',
                            'pricing_mode' => 'auto',
                            'attributes'   => [],
                        ]);
                        $isNew = true;
                    } else {
                        $product->update(['brand_id' => $brand->id]);
                    }

                    // 3. Product translation — upsert via query builder (composite PK gotcha)
                    $this->upsertProductTranslation($product->id, $locale, $name);

                    // 4. Variant — find or create by sku (simple product = same sku)
                    $variant = Variant::where('sku', $sku)->first();
                    if ($variant === null) {
                        $variant = Variant::create([
                            'product_id' => $product->id,
                            'sku'        => $sku,
                            'barcode'    => $ean,
                            'status'     => 'active',
                        ]);
                    } elseif ($ean !== null) {
                        $variant->update(['barcode' => $ean]);
                    }

                    // 5. Supplier offer — upsert (variant_id + supplier_id is UNIQUE)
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

                    // 6. Category (optional) — look up by name in category_translations
                    if ($categoryName !== null) {
                        $this->associateCategory($product, $categoryName, $locale);
                    }

                    if ($isNew) {
                        $imported++;
                    } else {
                        $updated++;
                    }
                });
            } catch (\Throwable $e) {
                $errors[] = ['row' => $rowNum, 'message' => $e->getMessage()];
            }
        }

        fclose($handle);

        return response()->json([
            'imported' => $imported,
            'updated'  => $updated,
            'errors'   => $errors,
            'skipped'  => $skipped,
        ]);
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private function findOrCreateBrand(string $name): Brand
    {
        $brand = Brand::whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
        if ($brand !== null) {
            return $brand;
        }

        $slug = $this->uniqueSlug('brands', Str::slug($name));

        return Brand::create([
            'name'      => $name,
            'slug'      => $slug,
            'is_active' => true,
        ]);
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
        } else {
            $slug = $this->uniqueSlug(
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
    }

    private function associateCategory(Product $product, string $categoryName, string $locale): void
    {
        // Try exact match in the given locale first, then any locale
        $translation = CategoryTranslation::whereRaw('LOWER(name) = ?', [strtolower($categoryName)])
            ->where('locale', $locale)
            ->first()
            ?? CategoryTranslation::whereRaw('LOWER(name) = ?', [strtolower($categoryName)])
            ->first();

        if ($translation === null) {
            return;
        }

        $categoryId = $translation->category_id;

        // Check if association already exists
        $alreadyLinked = DB::table('product_categories')
            ->where('product_id', $product->id)
            ->where('category_id', $categoryId)
            ->exists();

        if (!$alreadyLinked) {
            // is_primary = true only if this is the first category for the product
            $hasPrimary = DB::table('product_categories')
                ->where('product_id', $product->id)
                ->where('is_primary', true)
                ->exists();

            DB::table('product_categories')->insert([
                'product_id'  => $product->id,
                'category_id' => $categoryId,
                'is_primary'  => !$hasPrimary,
            ]);
        }
    }

    /**
     * Generates a unique slug for the given table/column, appending a numeric suffix if needed.
     * $extraWhere: additional WHERE conditions for the uniqueness check (e.g. ['locale' => 'es']).
     */
    private function uniqueSlug(
        string $table,
        string $base,
        string $column = 'slug',
        array $extraWhere = []
    ): string {
        $slug    = $base;
        $counter = 2;

        while (true) {
            $query = DB::table($table)->where($column, $slug);
            foreach ($extraWhere as $col => $val) {
                $query->where($col, $val);
            }
            if (!$query->exists()) {
                break;
            }
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
