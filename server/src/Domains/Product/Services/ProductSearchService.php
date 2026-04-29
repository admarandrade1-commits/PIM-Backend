<?php

declare(strict_types=1);

namespace Domains\Product\Services;

use Domains\Product\Models\Product;
use Illuminate\Support\Facades\DB;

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
     * Get automatic grouping suggestions using Meilisearch similarity (score >= 0.85).
     * Clusters similar products using Union-Find and returns groups of 2+ products.
     * Excludes pairs already dismissed in grouping_dismissals.
     *
     * @return array{data: array, meta: array{page: int, per_page: int, total_groups: int}}
     */
    public function getGroupingSuggestions(int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;

        // Candidate products: draft, no group_key, exactly 1 variant
        // Use subquery to filter by variant count (having on withCount fails in PgSQL without groupBy)
        $multiVariantProductIds = DB::table('variants')
            ->select('product_id')
            ->groupBy('product_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('product_id')
            ->toArray();

        $candidates = Product::where('status', 'draft')
            ->whereNull('group_key')
            ->whereHas('variants')
            ->when(
                ! empty($multiVariantProductIds),
                fn ($q) => $q->whereNotIn('id', $multiVariantProductIds)
            )
            ->with(['translations', 'variants'])
            ->orderBy('id')
            ->offset($offset)
            ->limit($limit)
            ->get();

        if ($candidates->isEmpty()) {
            return [
                'data' => [],
                'meta' => ['page' => $page, 'per_page' => $limit, 'total_groups' => 0],
            ];
        }

        // Fetch dismissed pairs for these candidates
        $candidateIds = $candidates->pluck('id')->toArray();
        $dismissed = DB::table('grouping_dismissals')
            ->whereIn('product_id_a', $candidateIds)
            ->orWhereIn('product_id_b', $candidateIds)
            ->get()
            ->map(fn ($r) => [$r->product_id_a, $r->product_id_b])
            ->toArray();

        $dismissedSet = [];
        foreach ($dismissed as [$a, $b]) {
            $dismissedSet["{$a}:{$b}"] = true;
            $dismissedSet["{$b}:{$a}"] = true;
        }

        // Union-Find structure
        $parent = [];
        $initParent = function (int $id) use (&$parent): void {
            if (! isset($parent[$id])) {
                $parent[$id] = $id;
            }
        };
        $find = function (int $id) use (&$parent, &$find): int {
            if ($parent[$id] !== $id) {
                $parent[$id] = $find($parent[$id]);
            }

            return $parent[$id];
        };
        $union = function (int $a, int $b) use (&$parent, &$find): void {
            $ra = $find($a);
            $rb = $find($b);
            if ($ra !== $rb) {
                $parent[$ra] = $rb;
            }
        };

        $productData = [];

        foreach ($candidates as $candidate) {
            $initParent($candidate->id);
            $name = $candidate->translations->firstWhere('locale', 'es')?->name ?? '';
            $productData[$candidate->id] = [
                'id'      => $candidate->id,
                'name'    => $name,
                'ean'     => $candidate->variants->first()?->barcode ?? '',
                'options' => $candidate->variants->first()?->options,
            ];

            if ($name === '') {
                continue;
            }

            $results = Product::search($name)
                ->options(['showRankingScore' => true, 'limit' => 10])
                ->raw();

            foreach (($results['hits'] ?? []) as $hit) {
                $hitId = (int) $hit['id'];
                $score = (float) ($hit['_rankingScore'] ?? 0);

                if ($hitId === $candidate->id || $score < 0.85) {
                    continue;
                }

                $pairKey = min($candidate->id, $hitId).':'.max($candidate->id, $hitId);
                if (isset($dismissedSet[$pairKey])) {
                    continue;
                }

                $initParent($hitId);

                if (! isset($productData[$hitId])) {
                    $productData[$hitId] = [
                        'id'      => $hitId,
                        'name'    => $hit['name'] ?? '',
                        'ean'     => $hit['eans'][0] ?? '',
                        'options' => null,
                    ];
                }

                $union($candidate->id, $hitId);
            }
        }

        // Build clusters
        $clusters = [];
        foreach ($productData as $id => $data) {
            $root = $find($id);
            $clusters[$root][] = $data;
        }

        // Keep only clusters with >= 2 products
        $groups = array_values(array_filter($clusters, fn ($c) => count($c) >= 2));

        // Build response with suggested name (shortest product name in group)
        $data = array_map(function (array $products): array {
            $names = array_column($products, 'name');
            $suggestedName = collect($names)
                ->filter()
                ->sortBy(fn ($n) => strlen($n))
                ->first() ?? '';

            return [
                'suggestedName' => $suggestedName,
                'products'      => array_values($products),
            ];
        }, $groups);

        return [
            'data' => $data,
            'meta' => [
                'page'         => $page,
                'per_page'     => $limit,
                'total_groups' => count($data),
            ],
        ];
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
        if (! empty($filters['proveedor_id'])) {
            $filterParts[] = 'supplier_ids = '.(int) $filters['proveedor_id'];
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
        if (($filters['has_images'] ?? null) === 'true') {
            $filterParts[] = 'has_images = true';
        }
        if (($filters['has_images'] ?? null) === 'false') {
            $filterParts[] = 'has_images = false';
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
