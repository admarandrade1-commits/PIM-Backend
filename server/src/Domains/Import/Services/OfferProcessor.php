<?php

declare(strict_types=1);

namespace Domains\Import\Services;

use Domains\Catalog\Repositories\Contracts\BrandRepositoryInterface;
use Domains\Catalog\Repositories\Contracts\CategoryRepositoryInterface;
use Domains\Import\DTOs\NormalizedOffer;
use Domains\Media\Repositories\Contracts\MediaRepositoryInterface;
use Domains\Pricing\Repositories\Contracts\SupplierOfferRepositoryInterface;
use Domains\Pricing\Repositories\Contracts\SupplierRepositoryInterface;
use Domains\Pricing\Services\SalePriceCalculator;
use Domains\Product\Models\Product;
use Domains\Product\Repositories\Contracts\ProductRepositoryInterface;
use Domains\Product\Repositories\Contracts\VariantRepositoryInterface;
use Domains\Shared\Repositories\Contracts\TranslationRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OfferProcessor
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly VariantRepositoryInterface $variants,
        private readonly SupplierOfferRepositoryInterface $supplierOffers,
        private readonly BrandRepositoryInterface $brands,
        private readonly CategoryRepositoryInterface $categories,
        private readonly MediaRepositoryInterface $media,
        private readonly TranslationRepositoryInterface $translations,
        private readonly SupplierRepositoryInterface $suppliers,
        private readonly SalePriceCalculator $salePriceCalculator,
    ) {}

    /**
     * @param  NormalizedOffer[]  $offers
     * @return array{processed: int, skipped: int, created: int}
     */
    public function process(string $supplierCode, array $offers): array
    {
        $supplier = $this->suppliers->findByCode($supplierCode);

        if ($supplier === null) {
            Log::channel('import')->error("[{$supplierCode}] Proveedor no encontrado en BD — abortando");
            return ['processed' => 0, 'skipped' => count($offers), 'created' => 0];
        }

        $barcodes = collect($offers)
            ->map(fn (NormalizedOffer $o) => $o->barcode)
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $variantMap = $this->variants->mapBarcodeToId($barcodes);

        $importStartedAt = now();
        $processed = 0;
        $skipped = 0;
        $created = 0;
        $newProductIds = [];

        $batches = array_chunk($offers, 500);
        $batchNum = 0;
        $totalBatches = count($batches);

        foreach ($batches as $batch) {
            $batchNum++;
            Log::channel('import')->info("[{$supplierCode}] Batch {$batchNum}/{$totalBatches} ({$processed} escritas hasta ahora)");

            DB::transaction(function () use ($batch, $supplier, &$variantMap, &$processed, &$skipped, &$created, &$newProductIds): void {
                foreach ($batch as $offer) {
                    if ($offer->barcode === null) {
                        $skipped++;
                        continue;
                    }

                    if (! isset($variantMap[$offer->barcode])) {
                        $result = $this->createProductFromOffer($offer);
                        $variantMap[$offer->barcode] = $result['variant_id'];

                        if ($result['is_new']) {
                            $newProductIds[] = $result['product_id'];
                            $created++;
                        }
                    }

                    $upsertData = [
                        'supplier_sku' => $offer->supplierSku,
                        'cost'         => $offer->cost,
                        'currency'     => $offer->currency,
                        'stock'        => $offer->stock,
                        'delivery_days'=> $offer->deliveryDays,
                        'url'          => $offer->url,
                        'fetched_at'   => now(),
                    ];

                    if ($offer->price !== null) {
                        $upsertData['price'] = $offer->price;
                    }

                    $this->supplierOffers->upsert(
                        $variantMap[$offer->barcode],
                        $supplier->id,
                        $upsertData
                    );

                    $processed++;
                }
            });
        }

        if ($processed > 0) {
            $zeroed = $this->supplierOffers->zeroStockForMissingOffers($supplier->id, $importStartedAt);
            if ($zeroed > 0) {
                Log::channel('import')->info("[{$supplierCode}] Stock a 0 para {$zeroed} ofertas no presentes en la importación");
            }

            $affectedProductIds = $this->supplierOffers->recalculateWinners($supplier->id);

            if (! empty($affectedProductIds)) {
                $this->recalculateAutoPrices($affectedProductIds);
                $this->products->reindexForSearch(
                    $affectedProductIds,
                    ['translations', 'brand', 'variants.supplierOffers.supplier', 'categories.translations']
                );
            }
        }

        if ($newProductIds !== []) {
            $this->products->reindexForSearch(
                $newProductIds,
                ['translations', 'brand', 'variants', 'categories.translations']
            );
        }

        Log::channel('import')->info(
            "[{$supplierCode}] Escritas: {$processed}, Creadas: {$created}, Sin barcode: {$skipped}"
        );

        return [
            'processed' => $processed,
            'skipped'   => $skipped,
            'created'   => $created,
        ];
    }

    /** @return array{product_id: int, variant_id: int, is_new: bool} */
    private function createProductFromOffer(NormalizedOffer $offer): array
    {
        if ($offer->groupKey !== null) {
            return $this->createGroupedProductFromOffer($offer);
        }
        return $this->createStandaloneProductFromOffer($offer);
    }

    /** @return array{product_id: int, variant_id: int, is_new: bool} */
    private function createGroupedProductFromOffer(NormalizedOffer $offer): array
    {
        $product = $this->products->findByGroupKey($offer->groupKey);
        $isNew = false;

        if ($product === null) {
            $product = $this->products->create([
                'sku'          => null,
                'group_key'    => $offer->groupKey,
                'brand_id'     => null,
                'attributes'   => [],
                'pricing_mode' => 'auto',
                'status'       => 'draft',
            ]);
            $isNew = true;
        }

        if ($isNew) {
            $name = $offer->name ?? $offer->groupKey;
            $this->translations->upsertProductTranslation(
                $product->id, 'es', $name, $this->uniqueSlug($name)
            );
            $this->enrichProduct($product, $offer);
        } elseif ($offer->name !== null) {
            $this->restoreNameIfEmpty($product->id, $offer->name);
        }

        $variant = $this->variants->findByBarcode($offer->barcode);

        if ($variant === null) {
            $variantSku = $offer->variantLabel !== null
                ? Str::slug($offer->variantLabel) . '-' . $offer->barcode
                : 'EAN-' . $offer->barcode;

            $options = $offer->variantLabel !== null
                ? ['variant' => $offer->variantLabel]
                : null;

            $variant = $this->variants->create([
                'product_id'   => $product->id,
                'sku'          => $variantSku,
                'barcode'      => $offer->barcode,
                'options'      => $options,
                'weight_grams' => $offer->weightKg !== null ? (int) round($offer->weightKg * 1000) : null,
                'sort_order'   => 0,
                'status'       => 'active',
            ]);

            // Associar imagens específicas da variante
            $this->attachVariantImages($product->id, $variant->id, $offer);
        }

        return [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'is_new'     => $isNew,
        ];
    }

    /** @return array{product_id: int, variant_id: int, is_new: bool} */
    private function createStandaloneProductFromOffer(NormalizedOffer $offer): array
    {
        $sku = "EAN-{$offer->barcode}";
        $product = $this->products->findBySku($sku);
        $isNew = false;

        if ($product === null) {
            $product = $this->products->create([
                'sku'          => $sku,
                'brand_id'     => null,
                'attributes'   => [],
                'pricing_mode' => 'auto',
                'status'       => 'draft',
            ]);
            $isNew = true;
        }

        if ($isNew) {
            $name = $offer->name ?? $sku;
            $this->translations->upsertProductTranslation(
                $product->id, 'es', $name, $this->uniqueSlug($name)
            );
            $this->enrichProduct($product, $offer);
        } elseif ($offer->name !== null) {
            $this->restoreNameIfEmpty($product->id, $offer->name);
        }

        $variant = $this->variants->findByBarcode($offer->barcode);

        if ($variant === null) {
            $variant = $this->variants->create([
                'product_id'   => $product->id,
                'sku'          => $sku,
                'barcode'      => $offer->barcode,
                'options'      => null,
                'weight_grams' => $offer->weightKg !== null ? (int) round($offer->weightKg * 1000) : null,
                'sort_order'   => 0,
                'status'       => 'active',
            ]);

            // Associar imagens específicas da variante
            $this->attachVariantImages($product->id, $variant->id, $offer);
        }

        return [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'is_new'     => $isNew,
        ];
    }

    /**
     * Associa todas as imagens de uma oferta ao produto, ligando cada uma à variante correspondente.
     * A primeira imagem é a capa (is_cover = true).
     */
    private function attachVariantImages(int $productId, int $variantId, NormalizedOffer $offer): void
    {
        // Recolhe todas as URLs de imagem: imageUrls tem prioridade, imageUrl é fallback
        $urls = $offer->imageUrls;
        if (empty($urls) && $offer->imageUrl !== null) {
            $urls = [$offer->imageUrl];
        }

        if (empty($urls)) {
            return;
        }

        $sortOrder = $this->media->maxSortOrder($productId) + 1;
        $isFirstImage = ! DB::table('product_media')->where('product_id', $productId)->exists();

        foreach ($urls as $index => $url) {
            if (empty($url)) {
                continue;
            }

            $mediaModel = $this->media->findByUrl($url)
                ?? $this->media->create([
                    'url'       => $url,
                    'type'      => 'image',
                    'file_name' => basename(parse_url($url, PHP_URL_PATH) ?? $url),
                    'mime_type' => 'image/jpeg',
                    'file_size' => 0,
                ]);

            $isCover = $isFirstImage && $index === 0;

            $this->media->attachToProduct(
                $productId,
                $mediaModel->id,
                $isCover,
                $sortOrder + $index,
                $variantId
            );
        }
    }

    private function enrichProduct(Product $product, NormalizedOffer $offer): void
    {
        if ($offer->brand !== null) {
            $brandSlug = Str::slug($offer->brand);
            $brand = $this->brands->firstOrCreate(
                ['slug' => $brandSlug],
                ['name' => $offer->brand, 'is_active' => true]
            );
            $this->products->updateById($product->id, ['brand_id' => $brand->id]);
        }

        if ($offer->category !== null) {
            $catCode = Str::slug($offer->category);
            $category = $this->categories->firstOrCreate(
                ['code' => $catCode],
                ['path' => $catCode, 'depth' => 0, 'sort_order' => 0, 'is_active' => true]
            );
            $this->translations->upsertCategoryTranslation($category->id, 'es', $offer->category, $catCode);

            if (! $this->categories->isProductAttached($category->id, $product->id)) {
                $isPrimary = ! $this->categories->hasProductPrimaryCategory($product->id);
                $this->categories->attachProduct($category->id, $product->id, $isPrimary);
            }
        }

        $attrUpdates = [];
        if ($offer->platform !== null) {
            $attrUpdates['platform'] = $offer->platform;
        }
        if (! empty($offer->specs)) {
            $attrUpdates = [...$attrUpdates, ...$offer->specs];
        }
        if (! empty($attrUpdates)) {
            $currentAttrs = $product->attributes ?? [];
            $this->products->updateById($product->id, [
                'attributes' => [...$currentAttrs, ...$attrUpdates],
            ]);
        }
    }

    private function recalculateAutoPrices(array $productIds): void
    {
        if (empty($productIds)) {
            return;
        }

        $updates = [];

        $withWinner = DB::table('products')
            ->join('variants', 'variants.product_id', '=', 'products.id')
            ->join('supplier_offers', function ($join): void {
                $join->on('supplier_offers.variant_id', '=', 'variants.id')
                    ->where('supplier_offers.is_winner', true);
            })
            ->whereIn('products.id', $productIds)
            ->where('products.sale_price_mode', 'auto')
            ->select('products.id as product_id', 'supplier_offers.cost')
            ->get();

        foreach ($withWinner as $row) {
            $updates[(int) $row->product_id] = (float) $row->cost;
        }

        $coveredIds = array_keys($updates);
        $uncoveredIds = array_values(array_diff($productIds, $coveredIds));

        if (! empty($uncoveredIds)) {
            $withCheapest = DB::table('products')
                ->join('variants', 'variants.product_id', '=', 'products.id')
                ->join('supplier_offers', 'supplier_offers.variant_id', '=', 'variants.id')
                ->whereIn('products.id', $uncoveredIds)
                ->where('products.sale_price_mode', 'auto')
                ->select('products.id as product_id', DB::raw('MIN(supplier_offers.cost) as cost'))
                ->groupBy('products.id')
                ->get();

            foreach ($withCheapest as $row) {
                $updates[(int) $row->product_id] = (float) $row->cost;
            }
        }

        foreach ($updates as $productId => $cost) {
            DB::table('products')
                ->where('id', $productId)
                ->update(['price' => $this->salePriceCalculator->calculate($cost)]);
        }

        $variantRows = DB::table('variants')
            ->join('supplier_offers', 'supplier_offers.variant_id', '=', 'variants.id')
            ->whereIn('variants.product_id', array_keys($updates))
            ->select(
                'variants.id as variant_id',
                DB::raw('MIN(CASE WHEN supplier_offers.is_winner THEN supplier_offers.cost END) as winner_cost'),
                DB::raw('MIN(supplier_offers.cost) as cheapest_cost')
            )
            ->groupBy('variants.id')
            ->get();

        foreach ($variantRows as $row) {
            $cost = $row->winner_cost ?? $row->cheapest_cost;
            if ($cost !== null) {
                DB::table('variants')
                    ->where('id', $row->variant_id)
                    ->update(['calculated_price' => $this->salePriceCalculator->calculate((float) $cost)]);
            }
        }
    }

    private function restoreNameIfEmpty(int $productId, string $name): void
    {
        DB::table('product_translations')
            ->where('product_id', $productId)
            ->where('locale', 'es')
            ->where('name', '')
            ->update(['name' => $name]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i = 1;

        while (DB::table('product_translations')->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
