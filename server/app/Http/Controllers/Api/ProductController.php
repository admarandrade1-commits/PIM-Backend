<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Media\UploadMediaRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\PriceHistory;
use App\Services\Media\MediaService;
use App\Services\Product\ProductService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $productService,
        private readonly MediaService $mediaService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $products = $this->productService->list($request->query());
        return ProductResource::collection($products);
    }

    public function show(string $id): ProductResource|JsonResponse
    {
        $product = $this->productService->findOrFail((int) $id);
        return new ProductResource($product);
    }

    public function update(UpdateProductRequest $request, string $id): ProductResource|JsonResponse
    {
        $product = $this->productService->findOrFail((int) $id);
        $updated = $this->productService->update($product, $request->validated());
        return new ProductResource($updated);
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
        $product  = $this->productService->findOrFail((int) $id);
        $uploaded = $this->mediaService->uploadForProduct($product, $request->file('images'));
        return response()->json(['media' => $uploaded], 201);
    }
}
