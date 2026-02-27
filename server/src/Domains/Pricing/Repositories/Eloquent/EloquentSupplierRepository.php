<?php

declare(strict_types=1);

namespace Domains\Pricing\Repositories\Eloquent;

use Domains\Pricing\Models\Supplier;
use Domains\Pricing\Repositories\Contracts\SupplierRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

final class EloquentSupplierRepository implements SupplierRepositoryInterface
{
    public function findActive(): Collection
    {
        return Supplier::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'reliability', 'is_active']);
    }

    public function findByCode(string $code): ?Supplier
    {
        return Supplier::where('code', $code)->first();
    }
}
