<?php

declare(strict_types=1);

namespace Domains\Pricing\Services;

use Domains\Pricing\Repositories\Contracts\SupplierRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

final class SupplierService
{
    public function __construct(
        private readonly SupplierRepositoryInterface $suppliers,
    ) {}

    public function listActive(): Collection
    {
        return $this->suppliers->findActive();
    }
}
