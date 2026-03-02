<?php

declare(strict_types=1);

namespace Domains\Catalog\Repositories\Eloquent;

use Domains\Catalog\Models\AttributeDefinition;
use Domains\Catalog\Repositories\Contracts\AttributeDefinitionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

final class EloquentAttributeDefinitionRepository implements AttributeDefinitionRepositoryInterface
{
    public function findAllOrdered(): Collection
    {
        return AttributeDefinition::orderBy('sort_order')->get();
    }

    public function findByCode(string $code): ?AttributeDefinition
    {
        return AttributeDefinition::where('code', $code)->first();
    }

    public function create(array $data): AttributeDefinition
    {
        return AttributeDefinition::create($data);
    }

    public function updateByCode(string $code, array $data): void
    {
        AttributeDefinition::where('code', $code)->update($data);
    }

    public function deleteByCode(string $code): void
    {
        AttributeDefinition::where('code', $code)->delete();
    }
}
