<?php

declare(strict_types=1);

namespace Domains\Product\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Domains\Media\Services\MediaService;
use Domains\Pricing\Repositories\Contracts\PriceHistoryRepositoryInterface;
use Domains\Product\Resources\ProductResource;
use Domains\Product\Services\DescriptionGeneratorService;
use Domains\Product\Services\ProductGroupingService;
use Domains\Product\Services\ProductMergeService;
use Domains\Product\Services\ProductSearchService;
use Domains\Product\Services\ProductService;
use Domains\Product\Repositories\Contracts\VariantRepositoryInterface;
use Domains\Shared\Repositories\Contracts\TranslationRepositoryInterface;
use Domains\Shared\Requests\Media\UploadMediaRequest;
use Domains\Shared\Requests\Product\ConfirmGroupingRequest;
use Domains\Shared\Requests\Product\UpdateProductRequest;
use Domains\Shared\Requests\Product\UpdateVariantRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;
use Spatie\RouteAttributes\Attributes\Delete;
use Spatie\RouteAttributes\Attributes\Get;
use Spatie\RouteAttributes\Attributes\Patch;
use Spatie\RouteAttributes\Attributes\Post;
use Spatie\RouteAttributes\Attributes\Prefix;
use Spatie\RouteAttributes\Attributes\Put;

#[Prefix('products')]
class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService,
        private readonly MediaService $mediaService,
        private readonly ProductMergeService $mergeService,
        private readonly ProductGroupingService $groupingService,
        private readonly ProductSearchService $searchService,
        private readonly PriceHistoryRepositoryInterface $priceHistory,
        private readonly VariantRepositoryInterface $variants,
        private readonly DescriptionGeneratorService $descriptionGenerator,
        private readonly TranslationRepositoryInterface $translations,
    ) {}

    #[Get('/')]
    #[OA\Get(
        path: '/products',
        operationId: 'listProducts',
        summary: 'List products with pagination and optional filters',
        tags: ['Products'],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', default: 50, maximum: 200)),
            new OA\Parameter(name: 'search', in: 'query', description: 'Full-text search (Meilisearch)', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'status', in: 'query', schema: new OA\Schema(type: 'string', enum: ['active', 'inactive', 'draft'])),
            new OA\Parameter(name: 'brand', in: 'query', description: 'Brand slug', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'category', in: 'query', description: 'Category slug', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'supplier', in: 'query', description: 'Supplier code', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'proveedor_id', in: 'query', description: 'Supplier ID', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'ean', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'sku', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'min_price', in: 'query', schema: new OA\Schema(type: 'number')),
            new OA\Parameter(name: 'max_price', in: 'query', schema: new OA\Schema(type: 'number')),
            new OA\Parameter(name: 'in_stock', in: 'query', schema: new OA\Schema(type: 'string', enum: ['true', 'false'])),
            new OA\Parameter(name: 'has_images', in: 'query', schema: new OA\Schema(type: 'string', enum: ['true', 'false'])),
            new OA\Parameter(name: 'has_descriptions', in: 'query', description: 'Filter by Spanish description presence (true=has description, false=empty)', schema: new OA\Schema(type: 'string', enum: ['true', 'false'])),
            new OA\Parameter(name: 'updated_after', in: 'query', description: 'ISO 8601 datetime — products updated on or after this date', schema: new OA\Schema(type: 'string', format: 'date-time', example: '2025-01-01T00:00:00Z')),
            new OA\Parameter(name: 'updated_before', in: 'query', description: 'ISO 8601 datetime — products updated on or before this date', schema: new OA\Schema(type: 'string', format: 'date-time', example: '2025-12-31T23:59:59Z')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Paginated list', content: new OA\JsonContent(ref: '#/components/schemas/PaginatedProductResponse')),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) ($request->query('per_page', 50)), 200);
        $page = max(1, (int) ($request->query('page', 1)));
        $search = $request->query('search');

        if ($search !== null && $search !== '') {
            $result = $this->searchService->searchPaginated($search, $request->query(), $perPage, $page);
        } else {
            $result = $this->productService->listWithFilters($request->query(), $perPage, $page);
        }

        return response()->json([
            'data' => ProductResource::collection($result['items']),
            'page' => $result['page'],
            'per_page' => $result['per_page'],
            'total' => $result['total'],
            'total_pages' => $result['total_pages'],
            'has_more' => $result['has_more'],
        ]);
    }

    #[Get('/grouping-suggestions')]
    #[OA\Get(
        path: '/products/grouping-suggestions',
        operationId: 'groupingSuggestions',
        summary: 'Get automatic product grouping suggestions (Meilisearch score >= 0.85)',
        tags: ['Products'],
        parameters: [
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer', default: 1)),
            new OA\Parameter(name: 'limit', in: 'query', schema: new OA\Schema(type: 'integer', default: 20, maximum: 50)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Grouping suggestions with clustered products'),
        ]
    )]
    public function groupingSuggestions(Request $request): JsonResponse
    {
        $page = max(1, (int) ($request->query('page', 1)));
        $limit = min(50, max(1, (int) ($request->query('limit', 20))));

        $result = $this->searchService->getGroupingSuggestions($page, $limit);

        return response()->json($result);
    }

    #[Post('/grouping-suggestions/dismiss')]
    #[OA\Post(
        path: '/products/grouping-suggestions/dismiss',
        operationId: 'dismissGroupingSuggestion',
        summary: 'Dismiss a grouping suggestion pair so it is not shown again',
        tags: ['Products'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['product_id_a', 'product_id_b'],
                properties: [
                    new OA\Property(property: 'product_id_a', type: 'integer'),
                    new OA\Property(property: 'product_id_b', type: 'integer'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Pair dismissed'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function dismissGrouping(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id_a' => ['required', 'integer', 'exists:products,id'],
            'product_id_b' => ['required', 'integer', 'exists:products,id', 'different:product_id_a'],
        ]);

        $a = (int) $validated['product_id_a'];
        $b = (int) $validated['product_id_b'];

        // Store canonical order: smaller id first
        [$low, $high] = $a < $b ? [$a, $b] : [$b, $a];

        DB::table('grouping_dismissals')->upsert(
            [['product_id_a' => $low, 'product_id_b' => $high]],
            ['product_id_a', 'product_id_b']
        );

        return response()->json(['dismissed' => true]);
    }

    #[Post('/confirm-grouping')]
    #[OA\Post(
        path: '/products/confirm-grouping',
        operationId: 'confirmGrouping',
        summary: 'Confirm a grouping: merge N products into 1 target with variant options',
        tags: ['Products'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/ConfirmGroupingRequest')
        ),
        responses: [
            new OA\Response(response: 200, description: 'Grouping confirmed'),
            new OA\Response(response: 404, description: 'Product not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function confirmGrouping(ConfirmGroupingRequest $request): JsonResponse
    {
        $data = $request->validated();

        $result = $this->groupingService->confirmGrouping(
            targetProductId: (int) $data['target_product_id'],
            sourceProductIds: array_map('intval', $data['source_product_ids']),
            groupName: $data['group_name'],
            variantOptions: $this->parseVariantOptions($data['variant_options'] ?? []),
        );

        return response()->json($result);
    }

    /**
     * Convert string-keyed variant_options to int-keyed.
     *
     * @param  array<string, array> $raw
     * @return array<int, array>
     */
    private function parseVariantOptions(array $raw): array
    {
        $parsed = [];
        foreach ($raw as $variantId => $options) {
            $parsed[(int) $variantId] = $options;
        }

        return $parsed;
    }

    #[Get('/by-variant/{variantId}')]
    #[OA\Get(
        path: '/products/by-variant/{variantId}',
        operationId: 'showProductByVariant',
        summary: 'Get variant data by variant ID, optionally filtered by update date',
        tags: ['Products'],
        parameters: [
            new OA\Parameter(name: 'variantId', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'since', in: 'query', required: false, description: 'ISO 8601 datetime — returns 204 if nothing changed after this date', schema: new OA\Schema(type: 'string', format: 'date-time', example: '2025-01-01T00:00:00Z')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Variant data'),
            new OA\Response(response: 204, description: 'No changes since the given date'),
            new OA\Response(response: 404, description: 'Variant not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Invalid since parameter'),
        ]
    )]
    public function showByVariant(Request $request, string $variantId): JsonResponse|Response
    {
        $variant = $this->variants->findByIdWithOffers((int) $variantId);

        if ($variant === null) {
            abort(404, 'Variant not found');
        }

        $winnerOffer = $variant->supplierOffers->firstWhere('is_winner', true);

        if ($request->has('since')) {
            $validated = $request->validate(['since' => ['required', 'date']]);
            $since = Carbon::parse($validated['since']);

            $variantChanged = Carbon::parse($variant->updated_at)->gt($since);
            $offerChanged = $winnerOffer !== null && Carbon::parse($winnerOffer->updated_at)->gt($since);

            if (!$variantChanged && !$offerChanged) {
                return response()->noContent();
            }
        }

        return response()->json([
            'id' => $variant->id,
            'productId' => $variant->product_id,
            'sku' => $variant->sku,
            'barcode' => $variant->barcode,
            'options' => $variant->options,
            'status' => $variant->status,
            'stock' => $winnerOffer !== null ? (int) $winnerOffer->stock : 0,
            'price' => $variant->calculated_price !== null ? (float) $variant->calculated_price : null,
            'updatedAt' => $variant->updated_at,
        ]);
    }

    #[Get('/{id}')]
    #[OA\Get(
        path: '/products/{id}',
        operationId: 'showProduct',
        summary: 'Get a product by ID',
        tags: ['Products'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Product detail', content: new OA\JsonContent(ref: '#/components/schemas/Product')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function show(string $id): ProductResource
    {
        return new ProductResource($this->productService->findOrFail((int) $id));
    }

    #[Put('/{id}')]
    #[OA\Put(
        path: '/products/{id}',
        operationId: 'updateProduct',
        summary: 'Update a product',
        tags: ['Products'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/UpdateProductRequest')),
        responses: [
            new OA\Response(response: 200, description: 'Updated product', content: new OA\JsonContent(ref: '#/components/schemas/Product')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function update(UpdateProductRequest $request, string $id): ProductResource
    {
        $product = $this->productService->update((int) $id, $request->validated());

        return new ProductResource($product);
    }

    #[Post('/{id}/reset-sale-price')]
    #[OA\Post(
        path: '/products/{id}/reset-sale-price',
        operationId: 'resetSalePrice',
        summary: 'Reset sale price to automatic calculation based on winner cost',
        tags: ['Products'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Updated product', content: new OA\JsonContent(ref: '#/components/schemas/Product')),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function resetSalePrice(string $id): ProductResource
    {
        $product = $this->productService->resetSalePriceToAuto((int) $id);

        return new ProductResource($product);
    }

    #[Get('/{id}/similar')]
    #[OA\Get(
        path: '/products/{id}/similar',
        operationId: 'similarProducts',
        summary: 'Find similar products (duplicate detection via Meilisearch)',
        tags: ['Products'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Similar products list'),
        ]
    )]
    public function similar(string $id): JsonResponse
    {
        $product = $this->productService->findOrFail((int) $id);
        $hits = $this->searchService->findSimilar($product);

        return response()->json(['data' => $hits]);
    }

    #[Post('/{sourceId}/merge/{targetId}')]
    #[OA\Post(
        path: '/products/{sourceId}/merge/{targetId}',
        operationId: 'mergeProducts',
        summary: 'Merge source product into target (source is deleted)',
        tags: ['Products'],
        parameters: [
            new OA\Parameter(name: 'sourceId', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'targetId', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Merged successfully'),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Cannot merge into itself', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function merge(string $sourceId, string $targetId): JsonResponse
    {
        $mergedInto = $this->mergeService->merge((int) $sourceId, (int) $targetId);

        return response()->json(['merged_into' => $mergedInto]);
    }

    #[Post('/batch-updates-since')]
    #[OA\Post(
        path: '/products/batch-updates-since',
        operationId: 'productBatchUpdatesSince',
        summary: 'Check price/stock changes for multiple products since a given date. Returns only products with changes.',
        tags: ['Products'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['since', 'items'],
                properties: [
                    new OA\Property(property: 'since', type: 'string', format: 'date-time', example: '2025-01-01T00:00:00Z'),
                    new OA\Property(
                        property: 'items',
                        type: 'array',
                        maxItems: 500,
                        items: new OA\Items(
                            required: ['pay_tpv_id'],
                            properties: [new OA\Property(property: 'pay_tpv_id', type: 'integer')]
                        )
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Products with changes (empty array if none changed)',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(
                        properties: [
                            new OA\Property(property: 'pay_tpv_id', type: 'integer'),
                            new OA\Property(property: 'price', type: 'number', format: 'float', nullable: true),
                            new OA\Property(property: 'stock', type: 'integer'),
                            new OA\Property(property: 'priceChanged', type: 'boolean'),
                            new OA\Property(property: 'stockChanged', type: 'boolean'),
                        ]
                    )
                )
            ),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function batchUpdatesSince(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'since' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1', 'max:500'],
            'items.*.pay_tpv_id' => ['required', 'integer'],
        ]);

        $since = Carbon::parse($validated['since']);
        $productIds = array_values(array_unique(array_column($validated['items'], 'pay_tpv_id')));

        $latestPrices = DB::table('price_history')
            ->select(DB::raw('DISTINCT ON (product_id) product_id, sale_price, recorded_at'))
            ->whereIn('product_id', $productIds)
            ->orderByRaw('product_id, recorded_at DESC')
            ->get()
            ->keyBy('product_id');

        $baselinePrices = DB::table('price_history')
            ->select(DB::raw('DISTINCT ON (product_id) product_id, sale_price'))
            ->whereIn('product_id', $productIds)
            ->where('recorded_at', '<=', $since)
            ->orderByRaw('product_id, recorded_at DESC')
            ->get()
            ->keyBy('product_id');

        $winnerOffers = DB::table('supplier_offers as so')
            ->join('variants as v', 'so.variant_id', '=', 'v.id')
            ->select('v.product_id', 'so.stock', 'so.price', 'so.updated_at')
            ->whereIn('v.product_id', $productIds)
            ->where('so.is_winner', true)
            ->get()
            ->keyBy('product_id');

        $productPrices = DB::table('products')
            ->select('id', 'price')
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $results = [];
        foreach ($productIds as $productId) {
            $latest = $latestPrices->get($productId);
            $baseline = $baselinePrices->get($productId);
            $offer = $winnerOffers->get($productId);
            $product = $productPrices->get($productId);

            $priceChanged = $baseline !== null
                && $latest !== null
                && Carbon::parse($latest->recorded_at) > $since
                && (float) $latest->sale_price !== (float) $baseline->sale_price;

            $stockChanged = $offer !== null && Carbon::parse($offer->updated_at) > $since;

            if ($priceChanged || $stockChanged) {
                $currentPrice = $product?->price !== null
                    ? (float) $product->price
                    : ($offer?->price !== null ? (float) $offer->price : null);

                $results[] = [
                    'pay_tpv_id' => $productId,
                    'price' => $currentPrice,
                    'stock' => $offer !== null ? (int) $offer->stock : 0,
                    'priceChanged' => $priceChanged,
                    'stockChanged' => $stockChanged,
                ];
            }
        }

        return response()->json($results);
    }

    #[Get('/{id}/updates-since')]
    #[OA\Get(
        path: '/products/{id}/updates-since',
        operationId: 'productUpdatesSince',
        summary: 'Check if price or stock changed since a given date',
        tags: ['Products'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'since', in: 'query', required: true, description: 'ISO 8601 date or datetime', schema: new OA\Schema(type: 'string', format: 'date-time', example: '2025-01-01T00:00:00Z')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Price/stock change status',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'pay_tpv_id', type: 'integer'),
                        new OA\Property(property: 'hasChanges', type: 'boolean'),
                        new OA\Property(property: 'price', type: 'number', format: 'float', nullable: true),
                        new OA\Property(property: 'stock', type: 'integer'),
                        new OA\Property(property: 'priceChanged', type: 'boolean'),
                        new OA\Property(property: 'stockChanged', type: 'boolean'),
                    ]
                )
            ),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Invalid or missing since parameter'),
        ]
    )]
    public function updatesSince(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'since' => ['required', 'date'],
        ]);

        $since = Carbon::parse($validated['since']);
        $product = $this->productService->findOrFail((int) $id);

        $priceChanged = $this->priceHistory->hasPriceChangedSince($product->id, $since);

        $winnerOffer = $product->variants
            ->flatMap(fn ($v) => $v->supplierOffers)
            ->firstWhere('is_winner', true);

        $stockChanged = $winnerOffer !== null && $winnerOffer->updated_at > $since;
        $currentStock = $winnerOffer ? (int) $winnerOffer->stock : 0;

        $currentPrice = $product->price !== null
            ? (float) $product->price
            : ($winnerOffer?->price !== null ? (float) $winnerOffer->price : null);

        return response()->json([
            'pay_tpv_id' => $product->id,
            'hasChanges' => $priceChanged || $stockChanged,
            'price' => $currentPrice,
            'stock' => $currentStock,
            'priceChanged' => $priceChanged,
            'stockChanged' => $stockChanged,
        ]);
    }

    #[Get('/{id}/price-history')]
    #[OA\Get(
        path: '/products/{id}/price-history',
        operationId: 'priceHistory',
        summary: 'Get price history for a product (last 15 records)',
        tags: ['Products'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Price history records'),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function priceHistory(string $id): JsonResponse
    {
        $this->productService->findOrFail((int) $id);

        $data = $this->priceHistory->findByProduct((int) $id)->map(
            fn ($record) => [
                'date' => Carbon::parse($record->recorded_at)->locale('es')->isoFormat('DD MMM'),
                'salePrice' => (float) $record->sale_price,
                'costPrice' => (float) $record->cost_price,
                'competitors' => $record->competitors ?? (object) [],
            ]
        );

        return response()->json($data);
    }

    #[Post('/{id}/optimize-title')]
    #[OA\Post(
        path: '/products/{id}/optimize-title',
        operationId: 'optimizeTitle',
        summary: 'Generate an SEO-optimized title for a product via AI',
        tags: ['Products'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(
            content: new OA\JsonContent(
                properties: [new OA\Property(property: 'locale', type: 'string', example: 'es', default: 'es')]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Generated title', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'title', type: 'string')]
            )),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 502, description: 'ERP AI service error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function optimizeTitle(Request $request, string $id): JsonResponse
    {
        $locale = $request->input('locale', 'es');
        $product = $this->productService->findOrFail((int) $id);

        try {
            $title = $this->descriptionGenerator->optimizeTitle($product, $locale);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        $this->translations->updateProductTranslation((int) $id, $locale, ['name' => $title]);

        return response()->json(['title' => $title]);
    }

    #[Post('/{id}/generate-description')]
    #[OA\Post(
        path: '/products/{id}/generate-description',
        operationId: 'generateDescription',
        summary: 'Generate a product description via AI',
        tags: ['Products'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Generated description', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'description', type: 'string')]
            )),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 502, description: 'ERP AI service error', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function generateDescription(Request $request, string $id): JsonResponse
    {
        $locale = $request->input('locale', 'es');
        $product = $this->productService->findOrFail((int) $id);    

        try {
            $description = $this->descriptionGenerator->generateDescription($product, $locale);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        return response()->json(['description' => $description]);
    }

    #[Post('/{id}/media')]
    #[OA\Post(
        path: '/products/{id}/media',
        operationId: 'uploadMedia',
        summary: 'Upload images for a product',
        tags: ['Products'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\MediaType(mediaType: 'multipart/form-data', schema: new OA\Schema(
            properties: [new OA\Property(property: 'images[]', type: 'array', items: new OA\Items(type: 'string', format: 'binary'))]
        ))),
        responses: [
            new OA\Response(response: 201, description: 'Uploaded media'),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function uploadMedia(UploadMediaRequest $request, string $id): JsonResponse
    {
        $uploaded = $this->mediaService->uploadForProduct((int) $id, $request->file('images'));

        return response()->json(['media' => $uploaded], 201);
    }

    #[Patch('/{id}/media/{mediaId}/cover')]
    #[OA\Patch(
        path: '/products/{id}/media/{mediaId}/cover',
        operationId: 'setCoverMedia',
        summary: 'Set a media item as the cover image',
        tags: ['Products'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'mediaId', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Updated media list'),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
        ]
    )]
    public function setCover(string $id, string $mediaId): JsonResponse
    {
        $media = $this->mediaService->setCover((int) $id, (int) $mediaId);

        return response()->json(['media' => $media]);
    }

    #[Patch('/{id}/variants/{variantId}')]
    #[OA\Patch(
        path: '/products/{id}/variants/{variantId}',
        operationId: 'updateVariantOptions',
        summary: 'Update variant options (differentiating attributes)',
        tags: ['Products'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'variantId', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['options'],
                properties: [
                    new OA\Property(property: 'options', type: 'object', example: ['color' => 'Cian', 'storage' => '128GB']),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Variant updated'),
            new OA\Response(response: 404, description: 'Not found', content: new OA\JsonContent(ref: '#/components/schemas/ErrorResponse')),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function updateVariant(UpdateVariantRequest $request, string $id, string $variantId): JsonResponse
    {
        $product = $this->productService->findOrFail((int) $id);
        $variant = $this->variants->findById((int) $variantId);

        if ($variant === null || $variant->product_id !== $product->id) {
            abort(404, 'Variant not found for this product');
        }

        $this->variants->updateById((int) $variantId, ['options' => $request->validated()['options']]);

        return response()->json(['updated' => true]);
    }
}
