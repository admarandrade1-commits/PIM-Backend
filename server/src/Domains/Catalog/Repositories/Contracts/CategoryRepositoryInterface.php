<?php

declare(strict_types=1);

namespace Domains\Catalog\Repositories\Contracts;

use Domains\Catalog\Models\Category;
use Domains\Catalog\Models\CategoryTranslation;
use Illuminate\Database\Eloquent\Collection;

interface CategoryRepositoryInterface
{
    /** @return Collection<int, Category> */
    public function findActive(): Collection;

    public function findByCode(string $code): ?Category;

    public function findTranslationByName(string $name, ?string $locale = null): ?CategoryTranslation;

    public function create(array $data): Category;

    public function firstOrCreate(array $attributes, array $values = []): Category;

    public function attachProduct(int $categoryId, int $productId, bool $isPrimary): void;

    public function isProductAttached(int $categoryId, int $productId): bool;

    public function hasProductPrimaryCategory(int $productId): bool;

    public function detachAllFromProduct(int $productId): void;

    public function copyFromProduct(int $sourceProductId, int $targetProductId): void;
}
