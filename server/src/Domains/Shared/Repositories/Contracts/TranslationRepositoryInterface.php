<?php

declare(strict_types=1);

namespace Domains\Shared\Repositories\Contracts;

/**
 * Handles all translation tables with composite primary keys.
 * NEVER uses Eloquent ->save() or ->update() on model instances.
 * Always uses DB::table() to avoid Eloquent composite PK issues.
 */
interface TranslationRepositoryInterface
{
    // ── Product translations ────────────────────────────────────────────────

    public function upsertProductTranslation(
        int $productId,
        string $locale,
        string $name,
        string $slug,
        ?string $description = null
    ): void;

    public function updateProductTranslation(
        int $productId,
        string $locale,
        array $data
    ): void;

    public function productTranslationExists(int $productId, string $locale): bool;

    public function deleteProductTranslations(int $productId): void;

    public function copyProductTranslations(int $sourceProductId, int $targetProductId): void;

    // ── Category translations ───────────────────────────────────────────────

    public function upsertCategoryTranslation(
        int $categoryId,
        string $locale,
        string $name,
        string $slug
    ): void;
}
