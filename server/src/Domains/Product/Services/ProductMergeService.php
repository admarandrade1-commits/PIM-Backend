<?php

declare(strict_types=1);

namespace Domains\Product\Services;

use Domains\Catalog\Repositories\Contracts\CategoryRepositoryInterface;
use Domains\Media\Repositories\Contracts\MediaRepositoryInterface;
use Domains\Product\Repositories\Contracts\ProductRepositoryInterface;
use Domains\Product\Repositories\Contracts\VariantRepositoryInterface;
use Domains\Shared\Repositories\Contracts\TranslationRepositoryInterface;
use Illuminate\Support\Facades\DB;

final class ProductMergeService
{
    private const WITH_REINDEX = [
        'translations',
        'brand',
        'variants',
        'categories.translations',
    ];

    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly VariantRepositoryInterface $variants,
        private readonly TranslationRepositoryInterface $translations,
        private readonly CategoryRepositoryInterface $categories,
        private readonly MediaRepositoryInterface $media,
    ) {}

    /**
     * Merge source product into target. Source is deleted after merge.
     *
     * @throws \InvalidArgumentException
     */
    public function merge(int $sourceId, int $targetId): int
    {
        $source = $this->products->findByIdOrFail($sourceId, ['translations', 'categories']);
        $target = $this->products->findByIdOrFail($targetId);

        if ($source->id === $target->id) {
            throw new \InvalidArgumentException('Cannot merge a product into itself');
        }

        DB::transaction(function () use ($source, $target): void {
            $this->variants->moveToProduct($source->id, $target->id);
            $this->translations->copyProductTranslations($source->id, $target->id);
            $this->categories->copyFromProduct($source->id, $target->id);
            $this->media->detachAllFromProduct($source->id);
            $this->translations->deleteProductTranslations($source->id);
            $this->products->delete($source);
        });

        $this->products->reindexForSearch([$target->id], self::WITH_REINDEX);

        return $target->id;
    }
}
