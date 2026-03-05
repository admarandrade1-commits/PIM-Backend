<?php

declare(strict_types=1);

namespace Domains\Catalog\Repositories\Eloquent;

use Domains\Catalog\Models\Category;
use Domains\Catalog\Models\CategoryTranslation;
use Domains\Catalog\Repositories\Contracts\CategoryRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class EloquentCategoryRepository implements CategoryRepositoryInterface
{
    public function findActive(): Collection
    {
        return Category::with('translations')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    public function findByCode(string $code): ?Category
    {
        return Category::where('code', $code)->first();
    }

    public function findTranslationByName(string $name, ?string $locale = null): ?CategoryTranslation
    {
        $query = CategoryTranslation::whereRaw('LOWER(name) = ?', [strtolower($name)]);

        if ($locale !== null) {
            $query->where('locale', $locale);
        }

        return $query->first();
    }

    public function create(array $data): Category
    {
        return Category::create($data);
    }

    public function firstOrCreate(array $attributes, array $values = []): Category
    {
        return Category::firstOrCreate($attributes, $values);
    }

    public function attachProduct(int $categoryId, int $productId, bool $isPrimary): void
    {
        DB::table('product_categories')->insertOrIgnore([
            'product_id' => $productId,
            'category_id' => $categoryId,
            'is_primary' => $isPrimary,
        ]);
    }

    public function isProductAttached(int $categoryId, int $productId): bool
    {
        return DB::table('product_categories')
            ->where('product_id', $productId)
            ->where('category_id', $categoryId)
            ->exists();
    }

    public function hasProductPrimaryCategory(int $productId): bool
    {
        return DB::table('product_categories')
            ->where('product_id', $productId)
            ->where('is_primary', true)
            ->exists();
    }

    public function detachAllFromProduct(int $productId): void
    {
        DB::table('product_categories')->where('product_id', $productId)->delete();
    }

    public function copyFromProduct(int $sourceProductId, int $targetProductId): void
    {
        $existingCatIds = DB::table('product_categories')
            ->where('product_id', $targetProductId)
            ->pluck('category_id');

        DB::table('product_categories')
            ->where('product_id', $sourceProductId)
            ->whereNotIn('category_id', $existingCatIds)
            ->update(['product_id' => $targetProductId]);

        DB::table('product_categories')
            ->where('product_id', $sourceProductId)
            ->delete();
    }
}
