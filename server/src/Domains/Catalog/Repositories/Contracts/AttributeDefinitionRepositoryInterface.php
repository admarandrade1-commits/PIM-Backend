<?php

declare(strict_types=1);

namespace Domains\Catalog\Repositories\Contracts;

use Domains\Catalog\Models\AttributeDefinition;
use Illuminate\Database\Eloquent\Collection;

interface AttributeDefinitionRepositoryInterface
{
    /** @return Collection<int, AttributeDefinition> */
    public function findAllOrdered(): Collection;

    public function findByCode(string $code): ?AttributeDefinition;

    public function create(array $data): AttributeDefinition;

    public function updateByCode(string $code, array $data): void;

    public function deleteByCode(string $code): void;
}
