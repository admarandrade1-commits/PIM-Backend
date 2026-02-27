<?php

declare(strict_types=1);

namespace Domains\Catalog\Services;

use Domains\Catalog\Repositories\Contracts\AttributeDefinitionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

final class AttributeDefinitionService
{
    public function __construct(
        private readonly AttributeDefinitionRepositoryInterface $definitions,
    ) {}

    public function listOrdered(): Collection
    {
        return $this->definitions->findAllOrdered();
    }
}
