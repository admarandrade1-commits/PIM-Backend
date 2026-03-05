<?php

declare(strict_types=1);

namespace Domains\Catalog\Repositories\Contracts;

use Domains\Catalog\Models\Brand;
use Illuminate\Database\Eloquent\Collection;

interface BrandRepositoryInterface
{
    /** @return Collection<int, Brand> */
    public function findActive(): Collection;

    public function findBySlug(string $slug): ?Brand;

    public function findByNameCaseInsensitive(string $name): ?Brand;

    public function create(array $data): Brand;

    public function firstOrCreate(array $attributes, array $values = []): Brand;
}
