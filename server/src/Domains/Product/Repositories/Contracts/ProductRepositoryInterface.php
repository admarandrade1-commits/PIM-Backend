<?php

declare(strict_types=1);

namespace Domains\Product\Repositories\Contracts;

use Domains\Product\Models\Product;
use Illuminate\Database\Eloquent\Collection;

interface ProductRepositoryInterface
{
    public function findById(int $id, array $with = []): ?Product;

    public function findByIdOrFail(int $id, array $with = []): Product;

    public function findBySku(string $sku): ?Product;

    public function findByGroupKey(string $groupKey): ?Product;

    /** @return Collection<int, Product> */
    public function findWithFilters(array $filters, array $with = []): Collection;

    public function paginatedWithFilters(
        array $filters,
        array $with,
        int $perPage,
        int $page
    ): array;

    public function create(array $data): Product;

    public function updateById(int $id, array $data): void;

    public function delete(Product $product): void;

    /** @param int[] $ids */
    public function reindexForSearch(array $ids, array $with = []): void;
}
