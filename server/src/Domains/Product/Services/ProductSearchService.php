<?php

declare(strict_types=1);

namespace Domains\Product\Services;

use Domains\Product\Models\Product;

final class ProductSearchService
{
    /**
     * Find similar products by name using Meilisearch (for duplicate detection).
     * Excludes the original product from results.
     *
     * @return array<int, array{id: int, name: string, brand: string, ean: string, score: float}>
     */
    public function findSimilar(Product $product, int $limit = 5): array
    {
        $name = $product->translations->firstWhere('locale', 'es')?->name ?? '';

        if ($name === '') {
            return [];
        }

        $results = Product::search($name)
            ->options(['showRankingScore' => true, 'limit' => $limit + 1])
            ->raw();

        $hits = [];

        foreach (($results['hits'] ?? []) as $hit) {
            if ((int) $hit['id'] === $product->id) {
                continue;
            }

            $hits[] = [
                'id' => (int) $hit['id'],
                'name' => $hit['name'] ?? '',
                'brand' => $hit['brand'] ?? '',
                'ean' => $hit['eans'][0] ?? '',
                'score' => round((float) ($hit['_rankingScore'] ?? 0), 3),
            ];

            if (count($hits) >= $limit) {
                break;
            }
        }

        return $hits;
    }

    /**
     * Build a Meilisearch-paginated query with filters.
     */
    public function searchPaginated(
        string $query,
        array $filters,
        int $perPage,
        int $page
    ): array {
        $meiliQuery = Product::search($query);

        $filterParts = [];

        if (! empty($filters['status'])) {
            $filterParts[] = 'status = "'.addcslashes($filters['status'], '"\\').'"';
        }
        if (! empty($filters['brand'])) {
            $filterParts[] = 'brand_slug = "'.addcslashes($filters['brand'], '"\\').'"';
        }
        if (! empty($filters['category'])) {
            $filterParts[] = 'category_slugs = "'.addcslashes($filters['category'], '"\\').'"';
        }
        if (! empty($filters['supplier'])) {
            $filterParts[] = 'supplier_codes = "'.addcslashes($filters['supplier'], '"\\').'"';
        }
        if (! empty($filters['ean'])) {
            $filterParts[] = 'eans = "'.addcslashes($filters['ean'], '"\\').'"';
        }
        if (! empty($filters['min_price'])) {
            $filterParts[] = 'cost >= '.(float) $filters['min_price'];
        }
        if (! empty($filters['max_price'])) {
            $filterParts[] = 'cost <= '.(float) $filters['max_price'];
        }
        if (($filters['in_stock'] ?? null) === 'true') {
            $filterParts[] = 'stock > 0';
        }

        if (! empty($filterParts)) {
            $meiliQuery->options(['filter' => implode(' AND ', $filterParts)]);
        }

        $sku = $filters['sku'] ?? null;

        $paginator = $meiliQuery
            ->query(fn ($q) => $q
                ->with([
                    'translations',
                    'brand',
                    'variants.supplierOffers.supplier',
                    'categories.translations',
                    'media' => fn ($q) => $q->wherePivot('is_cover', true)
                        ->orderBy('product_media.sort_order'),
                ])
                ->when($sku, fn ($q, $sku) => $q->where(function ($q) use ($sku): void {
                    $q->where('sku', 'ILIKE', "%{$sku}%")
                        ->orWhereHas('variants', fn ($v) => $v->where('sku', 'ILIKE', "%{$sku}%"));
                })
                )
            )
            ->paginate($perPage, 'page', $page);

        $total = $paginator->total();

        return [
            'items' => $paginator->items(),
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $perPage > 0 ? (int) ceil($total / $perPage) : 0,
            'has_more' => $paginator->hasMorePages(),
        ];
    }
}
