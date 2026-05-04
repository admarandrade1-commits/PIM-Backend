<?php

declare(strict_types=1);

namespace Domains\Product\Repositories\Eloquent;

use Domains\Product\Models\Product;
use Domains\Product\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

final class EloquentProductRepository implements ProductRepositoryInterface
{
    public function findById(int $id, array $with = []): ?Product
    {
        return Product::with($with)->find($id);
    }

    public function findByIdOrFail(int $id, array $with = []): Product
    {
        return Product::with($with)->findOrFail($id);
    }

    public function findBySku(string $sku): ?Product
    {
        return Product::where('sku', $sku)->first();
    }

    public function findByGroupKey(string $groupKey): ?Product
    {
        return Product::where('group_key', $groupKey)->first();
    }

    public function findWithFilters(array $filters, array $with = []): Collection
    {
        $query = Product::with($with);

        $this->applyFilters($query, $filters);

        return $query->orderBy('id')->get();
    }

    public function paginatedWithFilters(
        array $filters,
        array $with,
        int $perPage,
        int $page
    ): array {
        $query = Product::with($with);

        $this->applyFilters($query, $filters);

        $total = (clone $query)->count();
        $direction = ($filters['sort'] ?? '') === 'id_desc' ? 'desc' : 'asc';
        $products = $query->orderBy('id', $direction)
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        return [
            'items' => $products,
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $perPage > 0 ? (int) ceil($total / $perPage) : 0,
            'has_more' => ($page * $perPage) < $total,
        ];
    }

    public function create(array $data): Product
    {
        return Product::create($data);
    }

    public function updateById(int $id, array $data): void
    {
        Product::where('id', $id)->update($data);
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }

    public function reindexForSearch(array $ids, array $with = []): void
    {
        if (empty($ids)) {
            return;
        }

        Product::whereIn('id', $ids)->with($with)->get()->searchable();
    }

    private function applyFilters(\Illuminate\Database\Eloquent\Builder $query, array $filters): void
    {
        if (! empty($filters['brand'])) {
            $query->whereHas('brand', fn ($q) => $q->where('slug', $filters['brand']));
        }

        if (! empty($filters['category'])) {
            $query->whereHas(
                'categories.translations',
                fn ($q) => $q->where('slug', $filters['category'])
            );
        }

        if (! empty($filters['supplier'])) {
            $query->whereHas(
                'variants.supplierOffers.supplier',
                fn ($q) => $q->where('code', $filters['supplier'])
            );
        }

        if (! empty($filters['proveedor_id'])) {
            $query->whereHas(
                'variants.supplierOffers',
                fn ($q) => $q->where('supplier_id', (int) $filters['proveedor_id'])
            );
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['ean'])) {
            $query->whereHas('variants', fn ($q) => $q->where('barcode', $filters['ean']));
        }

        if (! empty($filters['sku'])) {
            $sku = $filters['sku'];
            $query->where(function ($q) use ($sku): void {
                $q->where('sku', 'ILIKE', "%{$sku}%")
                    ->orWhereHas('variants', fn ($v) => $v->where('sku', 'ILIKE', "%{$sku}%"));
            });
        }

        if (! empty($filters['min_price'])) {
            $query->whereHas(
                'variants.supplierOffers',
                fn ($q) => $q->where('is_winner', true)->where('cost', '>=', (float) $filters['min_price'])
            );
        }

        if (! empty($filters['max_price'])) {
            $query->whereHas(
                'variants.supplierOffers',
                fn ($q) => $q->where('is_winner', true)->where('cost', '<=', (float) $filters['max_price'])
            );
        }

        if (($filters['in_stock'] ?? null) === 'true') {
            $query->whereHas(
                'variants.supplierOffers',
                fn ($q) => $q->where('is_winner', true)->where('stock', '>', 0)
            );
        }

        if (($filters['has_images'] ?? null) === 'true') {
            $query->whereHas('media');
        }

        if (($filters['has_images'] ?? null) === 'false') {
            $query->whereDoesntHave('media');
        }

        if (($filters['has_descriptions'] ?? null) === 'true') {
            $query->whereHas('translations', fn ($q) => $q
                ->where('locale', 'es')
                ->whereNotNull('description')
                ->where('description', '!=', '')
            );
        }

        if (($filters['has_descriptions'] ?? null) === 'false') {
            $query->where(function ($q): void {
                $q->whereDoesntHave('translations', fn ($t) => $t->where('locale', 'es'))
                    ->orWhereHas('translations', fn ($t) => $t
                        ->where('locale', 'es')
                        ->where(fn ($s) => $s->whereNull('description')->orWhere('description', ''))
                    );
            });
        }

        if (! empty($filters['updated_after'])) {
            $query->where('updated_at', '>=', $filters['updated_after']);
        }

        if (! empty($filters['updated_before'])) {
            $query->where('updated_at', '<=', $filters['updated_before']);
        }
    }
}
