<?php

declare(strict_types=1);

namespace Domains\Shared\Repositories\Eloquent;

use Domains\Product\Models\ProductTranslation;
use Domains\Shared\Repositories\Contracts\TranslationRepositoryInterface;
use Illuminate\Support\Facades\DB;

/**
 * Handles all translation tables with composite primary keys.
 * NEVER uses Eloquent ->save() or ->update() on model instances.
 * Always uses DB::table() to bypass Eloquent composite PK issues.
 */
final class EloquentTranslationRepository implements TranslationRepositoryInterface
{
    // ── Product translations ────────────────────────────────────────────────

    public function upsertProductTranslation(
        int $productId,
        string $locale,
        string $name,
        string $slug,
        ?string $description = null
    ): void {
        DB::table('product_translations')->insertOrIgnore([
            'product_id' => $productId,
            'locale' => $locale,
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
        ]);
    }

    public function updateProductTranslation(int $productId, string $locale, array $data): void
    {
        DB::table('product_translations')
            ->where('product_id', $productId)
            ->where('locale', $locale)
            ->update($data);
    }

    public function productTranslationExists(int $productId, string $locale): bool
    {
        return ProductTranslation::where('product_id', $productId)
            ->where('locale', $locale)
            ->exists();
    }

    public function deleteProductTranslations(int $productId): void
    {
        DB::table('product_translations')->where('product_id', $productId)->delete();
    }

    public function copyProductTranslations(int $sourceProductId, int $targetProductId): void
    {
        $translations = DB::table('product_translations')
            ->where('product_id', $sourceProductId)
            ->get();

        foreach ($translations as $t) {
            DB::table('product_translations')->insertOrIgnore([
                'product_id' => $targetProductId,
                'locale' => $t->locale,
                'name' => $t->name,
                'slug' => $t->slug,
                'description' => $t->description,
            ]);
        }
    }

    // ── Category translations ───────────────────────────────────────────────

    public function upsertCategoryTranslation(
        int $categoryId,
        string $locale,
        string $name,
        string $slug
    ): void {
        DB::table('category_translations')->insertOrIgnore([
            'category_id' => $categoryId,
            'locale' => $locale,
            'name' => $name,
            'slug' => $slug,
        ]);
    }
}
