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
}
