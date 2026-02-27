<?php

declare(strict_types=1);

namespace Domains\Catalog\Services;

use Domains\Catalog\Repositories\Contracts\BrandRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

final class BrandService
{
    public function __construct(
        private readonly BrandRepositoryInterface $brands,
    ) {}

    public function listActive(): Collection
    {
        return $this->brands->findActive();
    }
}
