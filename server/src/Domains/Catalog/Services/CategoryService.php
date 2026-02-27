<?php

declare(strict_types=1);

namespace Domains\Catalog\Services;

use Domains\Catalog\Models\Category;
use Domains\Catalog\Repositories\Contracts\CategoryRepositoryInterface;
use Illuminate\Support\Collection;

final class CategoryService
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
    ) {}

    public function listActive(): Collection
    {
        return $this->categories->findActive()->map(
            fn (Category $category): array => $this->formatCategory($category)
        )->values();
    }

    private function formatCategory(Category $category): array
    {
        $translations = [];
        foreach ($category->translations as $t) {
            $translations[$t->locale] = [
                'name' => $t->name,
                'slug' => $t->slug,
            ];
        }

        return [
            'id' => $category->id,
            'code' => $category->code,
            'path' => $category->path,
            'depth' => $category->depth,
            'translations' => $translations,
        ];
    }
}
