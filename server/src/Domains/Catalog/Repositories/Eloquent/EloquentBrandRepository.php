<?php

declare(strict_types=1);

namespace Domains\Catalog\Repositories\Eloquent;

use Domains\Catalog\Models\Brand;
use Domains\Catalog\Repositories\Contracts\BrandRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

final class EloquentBrandRepository implements BrandRepositoryInterface
{
    public function findActive(): Collection
    {
        return Brand::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'logo_url', 'is_active']);
    }

    public function findBySlug(string $slug): ?Brand
    {
        return Brand::where('slug', $slug)->first();
    }

    public function findByNameCaseInsensitive(string $name): ?Brand
    {
        return Brand::whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
    }

    public function create(array $data): Brand
    {
        return Brand::create($data);
    }

    public function firstOrCreate(array $attributes, array $values = []): Brand
    {
        return Brand::firstOrCreate($attributes, $values);
    }
}
