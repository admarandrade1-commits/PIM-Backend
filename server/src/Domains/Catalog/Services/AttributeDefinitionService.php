<?php

declare(strict_types=1);

namespace Domains\Catalog\Services;

use Domains\Catalog\Models\AttributeDefinition;
use Domains\Catalog\Repositories\Contracts\AttributeDefinitionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class AttributeDefinitionService
{
    public function __construct(
        private readonly AttributeDefinitionRepositoryInterface $definitions,
    ) {}

    public function listOrdered(): Collection
    {
        return $this->definitions->findAllOrdered();
    }

    public function create(array $data): AttributeDefinition
    {
        return $this->definitions->create($data);
    }

    public function update(string $code, array $data): AttributeDefinition
    {
        $definition = $this->definitions->findByCode($code);

        if ($definition === null) {
            throw new ModelNotFoundException("AttributeDefinition [{$code}] not found");
        }

        $this->definitions->updateByCode($code, $data);

        return $this->definitions->findByCode($code);
    }

    public function delete(string $code): void
    {
        $definition = $this->definitions->findByCode($code);

        if ($definition === null) {
            throw new ModelNotFoundException("AttributeDefinition [{$code}] not found");
        }

        $this->definitions->deleteByCode($code);
    }
}
