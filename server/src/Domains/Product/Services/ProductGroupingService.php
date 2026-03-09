<?php

declare(strict_types=1);

namespace Domains\Product\Services;

use Domains\Catalog\Repositories\Contracts\CategoryRepositoryInterface;
use Domains\Media\Repositories\Contracts\MediaRepositoryInterface;
use Domains\Product\Models\Product;
use Domains\Product\Repositories\Contracts\ProductRepositoryInterface;
use Domains\Product\Repositories\Contracts\VariantRepositoryInterface;
use Domains\Shared\Repositories\Contracts\TranslationRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ProductGroupingService
{
    private const WITH_REINDEX = [
        'translations',
        'brand',
        'variants.supplierOffers.supplier',
        'categories.translations',
    ];

    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly VariantRepositoryInterface $variants,
        private readonly TranslationRepositoryInterface $translations,
        private readonly CategoryRepositoryInterface $categories,
        private readonly MediaRepositoryInterface $media,
        private readonly SlugService $slugService,
    ) {}

    /**
     * Confirm a grouping: move variants from source products to target,
     * assign options, update name, and delete empty sources.
     *
     * @param  int                    $targetProductId
     * @param  int[]                  $sourceProductIds
     * @param  string                 $groupName
     * @param  array<int, array>      $variantOptions  variant_id => options
     * @return array{product_id: int, group_name: string, variants_count: int, deleted_product_ids: int[]}
     */
    public function confirmGrouping(
        int $targetProductId,
        array $sourceProductIds,
        string $groupName,
        array $variantOptions
    ): array {
        $target = $this->products->findByIdOrFail($targetProductId, [
            'variants', 'translations', 'categories', 'brand',
        ]);

        $sources = Product::whereIn('id', $sourceProductIds)
            ->with(['variants', 'translations', 'categories'])
            ->get();

        $this->validateProducts($target, $sources, $sourceProductIds);
        $this->validateVariantOptions($target, $sources, $variantOptions);

        $deletedIds = DB::transaction(function () use ($target, $sources, $groupName, $variantOptions): array {
            $groupKey = $this->generateGroupKey($target, $groupName);

            $this->products->updateById($target->id, ['group_key' => $groupKey]);

            $this->updateTargetName($target->id, $groupName);

            $this->applyVariantOptions($target->variants, $variantOptions);

            $deletedIds = [];
            foreach ($sources as $source) {
                $this->applyVariantOptions($source->variants, $variantOptions);

                $this->variants->moveToProduct($source->id, $target->id);

                $this->categories->copyFromProduct($source->id, $target->id);
                $this->media->detachAllFromProduct($source->id);
                $this->translations->deleteProductTranslations($source->id);
                $this->products->delete($source);

                $deletedIds[] = $source->id;
            }

            $this->cleanupDismissals($deletedIds);

            return $deletedIds;
        });

        $this->products->reindexForSearch([$target->id], self::WITH_REINDEX);

        $variantsCount = DB::table('variants')
            ->where('product_id', $target->id)
            ->count();

        return [
            'product_id' => $target->id,
            'group_name' => $groupName,
            'variants_count' => $variantsCount,
            'deleted_product_ids' => $deletedIds,
        ];
    }

    private function validateProducts(Product $target, $sources, array $sourceProductIds): void
    {
        $foundIds = $sources->pluck('id')->toArray();
        $missingIds = array_diff($sourceProductIds, $foundIds);

        if (! empty($missingIds)) {
            throw new \InvalidArgumentException(
                'Source products not found: ' . implode(', ', $missingIds)
            );
        }

        if ($target->variants->isEmpty()) {
            throw new \InvalidArgumentException(
                "Target product #{$target->id} has no variants."
            );
        }

        foreach ($sources as $source) {
            if ($source->variants->isEmpty()) {
                throw new \InvalidArgumentException(
                    "Source product #{$source->id} has no variants."
                );
            }
        }
    }

    private function validateVariantOptions(Product $target, $sources, array $variantOptions): void
    {
        if (empty($variantOptions)) {
            return;
        }

        $allVariantIds = $target->variants->pluck('id')->toArray();
        foreach ($sources as $source) {
            $allVariantIds = array_merge($allVariantIds, $source->variants->pluck('id')->toArray());
        }

        $invalidIds = array_diff(array_map('intval', array_keys($variantOptions)), $allVariantIds);

        if (! empty($invalidIds)) {
            throw new \InvalidArgumentException(
                'variant_options contains invalid variant IDs: ' . implode(', ', $invalidIds)
            );
        }
    }

    private function generateGroupKey(Product $target, string $groupName): string
    {
        $brandSlug = $target->brand?->slug ?? 'unknown';
        $nameSlug = Str::slug($groupName);
        $baseKey = "{$brandSlug}:{$nameSlug}";

        $existing = DB::table('products')
            ->where('group_key', $baseKey)
            ->where('id', '!=', $target->id)
            ->exists();

        if (! $existing) {
            return $baseKey;
        }

        $counter = 2;
        while (DB::table('products')
            ->where('group_key', "{$baseKey}-{$counter}")
            ->where('id', '!=', $target->id)
            ->exists()
        ) {
            $counter++;
        }

        return "{$baseKey}-{$counter}";
    }

    private function updateTargetName(int $targetId, string $groupName): void
    {
        $slug = Str::slug($groupName);

        if ($this->translations->productTranslationExists($targetId, 'es')) {
            $this->translations->updateProductTranslation($targetId, 'es', [
                'name' => $groupName,
                'slug' => $slug,
            ]);
        } else {
            $this->translations->upsertProductTranslation(
                $targetId,
                'es',
                $groupName,
                $slug
            );
        }
    }

    private function applyVariantOptions($variants, array $variantOptions): void
    {
        foreach ($variants as $variant) {
            $variantId = $variant->id;
            if (isset($variantOptions[$variantId])) {
                $this->variants->updateById($variantId, [
                    'options' => $variantOptions[$variantId],
                ]);
            }
        }
    }

    private function cleanupDismissals(array $deletedProductIds): void
    {
        if (empty($deletedProductIds)) {
            return;
        }

        DB::table('grouping_dismissals')
            ->whereIn('product_id_a', $deletedProductIds)
            ->orWhereIn('product_id_b', $deletedProductIds)
            ->delete();
    }
}
