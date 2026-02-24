<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Media\UploadMediaRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Media;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\SupplierOffer;
use App\Services\Media\MediaService;
use App\Services\Product\ProductService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService,
        private readonly MediaService $mediaService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Product::with([
            'translations',
            'brand',
            'variants.supplierOffers.supplier',
            'categories.translations',
            'media' => fn($q) => $q->wherePivot('is_cover', true)
                                   ->orderBy('product_media.sort_order'),
        ]);

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search): void {
                $q->whereHas(
                    'translations',
                    fn($t) => $t->where('name', 'ILIKE', "%{$search}%")
                )->orWhereHas(
                    'variants',
                    fn($v) => $v->where('sku', 'ILIKE', "%{$search}%")
                               ->orWhere('barcode', 'ILIKE', "%{$search}%")
                );
            });
        }

        if ($brand = $request->query('brand')) {
            $query->whereHas(
                'brand',
                fn($q) => $q->where('slug', $brand)
            );
        }

        if ($category = $request->query('category')) {
            $query->whereHas(
                'categories.translations',
                fn($q) => $q->where('slug', $category)
            );
        }

        if ($supplier = $request->query('supplier')) {
            $query->whereHas(
                'variants.supplierOffers.supplier',
                fn($q) => $q->where('code', $supplier)
            );
        }

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($ean = $request->query('ean')) {
            $query->whereHas('variants', fn($q) => $q->where('barcode', $ean));
        }

        if ($sku = $request->query('sku')) {
            $query->where(function ($q) use ($sku): void {
                $q->where('sku', 'ILIKE', "%{$sku}%")
                  ->orWhereHas('variants', fn($v) => $v->where('sku', 'ILIKE', "%{$sku}%"));
            });
        }

        if ($minPrice = $request->query('min_price')) {
            $query->whereHas(
                'variants.supplierOffers',
                fn($q) => $q->where('is_winner', true)->where('cost', '>=', (float) $minPrice)
            );
        }

        if ($maxPrice = $request->query('max_price')) {
            $query->whereHas(
                'variants.supplierOffers',
                fn($q) => $q->where('is_winner', true)->where('cost', '<=', (float) $maxPrice)
            );
        }

        if ($request->query('in_stock') === 'true') {
            $query->whereHas(
                'variants.supplierOffers',
                fn($q) => $q->where('is_winner', true)->where('stock', '>', 0)
            );
        }

        $perPage = min((int) ($request->query('per_page', 50)), 200);
        $afterId = $request->query('after_id');

        $total = (clone $query)->count();

        if ($afterId !== null) {
            $query->where('id', '>', (int) $afterId);
        }

        $products = $query->orderBy('id')->limit($perPage + 1)->get();

        $hasMore    = $products->count() > $perPage;
        $items      = $hasMore ? $products->take($perPage) : $products;
        $nextCursor = $hasMore ? $items->last()->id : null;

        return response()->json([
            'data'        => ProductResource::collection($items),
            'next_cursor' => $nextCursor,
            'has_more'    => $hasMore,
            'per_page'    => $perPage,
            'total'       => $total,
        ]);
    }

    public function show(string $id): ProductResource|JsonResponse
    {
        $product = $this->productService->findOrFail((int) $id);
        return new ProductResource($product);
    }

    public function update(UpdateProductRequest $request, string $id): ProductResource|JsonResponse
    {
        $product = Product::find((int) $id);

        if (!$product) {
            return response()->json(['error' => 'Product not found'], 404);
        }

        $data = $request->all();
        $fillable = [];

        if (isset($data['status'])) {
            $fillable['status'] = $data['status'];
        }

        if (isset($data['pricing_mode'])) {
            $fillable['pricing_mode'] = $data['pricing_mode'];
        }

        if (isset($data['attributes']) && \is_array($data['attributes'])) {
            /** @var array $currentAttributes */
            $currentAttributes = $product->attributes ?? [];
            $fillable['attributes'] = [...$currentAttributes, ...$data['attributes']];
        }

        if (!empty($fillable)) {
            $product->update($fillable);
        }

        // Actualizar traducciones
        if (isset($data['descriptions']) && \is_array($data['descriptions'])) {
            foreach ($data['descriptions'] as $locale => $desc) {
                if (!\in_array($locale, ['es', 'en', 'fr'], true)) {
                    continue;
                }
                /** @var ProductTranslation|null $existing */
                $existing = ProductTranslation::where('product_id', $product->id)
                    ->where('locale', $locale)
                    ->first();

                if ($existing) {
                    $translationUpdate = [];
                    if (isset($desc['title'])) {
                        $translationUpdate['name'] = $desc['title'];
                    }
                    if (isset($desc['description'])) {
                        $translationUpdate['description'] = $desc['description'];
                    }
                    if (!empty($translationUpdate)) {
                        // Usamos el query builder para evitar el problema de clave primaria compuesta
                        ProductTranslation::where('product_id', $product->id)
                            ->where('locale', $locale)
                            ->update($translationUpdate);
                    }
                } else {
                    $name = $desc['title'] ?? '';
                    ProductTranslation::create([
                        'product_id'  => $product->id,
                        'locale'      => $locale,
                        'name'        => $name,
                        'slug'        => Str::slug($name) . '-' . $product->id . '-' . $locale,
                        'description' => $desc['description'] ?? null,
                    ]);
                }
            }
        }

        // Actualizar ganador manual
        if (
            isset($data['pricing_mode']) && $data['pricing_mode'] === 'manual'
            && isset($data['winner_supplier_name'])
        ) {
            $variant = $product->variants()->first();
            if ($variant) {
                SupplierOffer::where('variant_id', $variant->id)
                    ->update(['is_winner' => false]);

                SupplierOffer::where('variant_id', $variant->id)
                    ->whereHas('supplier', fn($q) => $q->where('name', $data['winner_supplier_name']))
                    ->first()?->update(['is_winner' => true]);
            }
        }

        // Actualizar cost_price / sale_price en el SupplierOffer ganador
        if (isset($data['cost_price']) || isset($data['sale_price'])) {
            $variant = $product->variants()->first();
            if ($variant) {
                $winnerOffer = $variant->supplierOffers()->where('is_winner', true)->first();
                if ($winnerOffer) {
                    if (isset($data['cost_price'])) {
                        $winnerOffer->update(['cost' => $data['cost_price']]);
                    }
                    if (isset($data['sale_price'])) {
                        $winnerOffer->update(['price' => $data['sale_price']]);
                    }
                }
            }
        }

        $product->load([
            'translations',
            'brand',
            'variants.supplierOffers.supplier',
            'categories.translations',
            'media',
        ]);

        return new ProductResource($product);
    }

    public function priceHistory(string $id): JsonResponse
    {
        $this->productService->findOrFail((int) $id);

        $records = PriceHistory::where('product_id', $id)
            ->orderBy('recorded_at', 'asc')
            ->limit(15)
            ->get();

        $data = $records->map(fn($record) => [
            'date'        => Carbon::parse($record->recorded_at)->locale('es')->isoFormat('DD MMM'),
            'salePrice'   => (float) $record->sale_price,
            'costPrice'   => (float) $record->cost_price,
            'competitors' => $record->competitors ?? (object) [],
        ]);

        return response()->json($data);
    }

    public function uploadMedia(UploadMediaRequest $request, string $id): JsonResponse
    {
        $product = Product::find((int) $id);

        if (!$product) {
            return response()->json(['error' => 'Product not found'], 404);
        }

        $request->validate([
            'images'   => 'required|array|min:1|max:10',
            'images.*' => 'required|file|mimes:jpeg,jpg,png,webp,gif|max:5120',
        ]);

        $uploaded = [];

        $existingCount = DB::table('product_media')
            ->where('product_id', $product->id)
            ->count();

        $isFirstBatch = $existingCount === 0;
        $batchIndex   = 0;

        foreach ($request->file('images') as $file) {
            $productDir = public_path("uploads/images/{$id}");

            if (!\is_dir($productDir)) {
                mkdir($productDir, 0755, true);
            }

            $originalName = $file->getClientOriginalName();
            $uniqueName   = uniqid() . '_' . $originalName;

            $file->move($productDir, $uniqueName);

            $fullPath  = $productDir . '/' . $uniqueName;
            $imageSize = @getimagesize($fullPath);
            $width     = $imageSize ? $imageSize[0] : null;
            $height    = $imageSize ? $imageSize[1] : null;

            $media = Media::create([
                'type'      => 'image',
                'file_name' => $originalName,
                'mime_type' => $file->getClientMimeType(),
                'file_size' => filesize($fullPath),
                'url'       => "/uploads/images/{$id}/{$uniqueName}",
                'width'     => $width,
                'height'    => $height,
            ]);

            $maxSort = DB::table('product_media')
                ->where('product_id', $product->id)
                ->max('sort_order') ?? -1;

            $isCover = $isFirstBatch && $batchIndex === 0;

            $product->media()->attach($media->id, [
                'is_cover'   => $isCover,
                'sort_order' => $maxSort + 1,
            ]);

            $uploaded[] = [
                'id'        => $media->id,
                'url'       => rtrim(config('app.url'), '/') . '/' . ltrim($media->url, '/'),
                'fileName'  => $media->file_name,
                'isCover'   => $isCover,
                'sortOrder' => $maxSort + 1,
            ];

            $batchIndex++;
        }

        return response()->json(['media' => $uploaded], 201);
    }

    public function setCover(string $id, string $mediaId): JsonResponse
    {
        $product = Product::find((int) $id);

        if (!$product) {
            return response()->json(['error' => 'Product not found'], 404);
        }

        $pivotExists = DB::table('product_media')
            ->where('product_id', $product->id)
            ->where('media_id', (int) $mediaId)
            ->exists();

        if (!$pivotExists) {
            return response()->json(['error' => 'Media not found for this product'], 404);
        }

        DB::transaction(function () use ($product, $mediaId): void {
            DB::table('product_media')
                ->where('product_id', $product->id)
                ->update(['is_cover' => false]);

            DB::table('product_media')
                ->where('product_id', $product->id)
                ->where('media_id', (int) $mediaId)
                ->update(['is_cover' => true]);
        });

        $product->load('media');

        $media = $product->media->map(fn($m) => [
            'id'        => $m->id,
            'url'       => rtrim(config('app.url'), '/') . '/' . ltrim($m->url, '/'),
            'fileName'  => $m->file_name,
            'isCover'   => (bool) $m->pivot->is_cover,
            'sortOrder' => (int) $m->pivot->sort_order,
        ])->values()->toArray();

        return response()->json(['media' => $media]);
    }
}
