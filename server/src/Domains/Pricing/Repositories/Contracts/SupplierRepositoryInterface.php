<?php

declare(strict_types=1);

namespace Domains\Pricing\Repositories\Contracts;

use Domains\Pricing\Models\Supplier;
use Illuminate\Database\Eloquent\Collection;

interface SupplierRepositoryInterface
{
    /** @return Collection<int, Supplier> */
    public function findActive(): Collection;

    public function findByCode(string $code): ?Supplier;
}
