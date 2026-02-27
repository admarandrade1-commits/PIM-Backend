<?php

declare(strict_types=1);

namespace Domains\Media\Services;

use Domains\Media\Models\Media;
use Domains\Media\Repositories\Contracts\MediaRepositoryInterface;
use Domains\Product\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Http\UploadedFile;

final class MediaService
{
    public function __construct(
        private readonly MediaRepositoryInterface $media,
        private readonly ProductRepositoryInterface $products,
    ) {}

    /**
     * @param  UploadedFile[]  $files
     * @return array<int, array{id: int, url: string, fileName: string, isCover: bool, sortOrder: int}>
     */
    public function uploadForProduct(int $productId, array $files): array
    {
        $this->products->findByIdOrFail($productId);
        $existingCount = $this->media->maxSortOrder($productId);
        $isFirstBatch = $existingCount === -1;
        $uploaded = [];
        $batchIndex = 0;

        foreach ($files as $file) {
            $mediaData = $this->storeFile($file, $productId);
            $mediaModel = $this->media->create($mediaData);

            $sortOrder = $this->media->maxSortOrder($productId) + 1;
            $isCover = $isFirstBatch && $batchIndex === 0;

            $this->media->attachToProduct($productId, $mediaModel->id, $isCover, $sortOrder);

            $uploaded[] = [
                'id' => $mediaModel->id,
                'url' => rtrim(config('app.url'), '/').'/'.ltrim($mediaModel->url, '/'),
                'fileName' => $mediaModel->file_name,
                'isCover' => $isCover,
                'sortOrder' => $sortOrder,
            ];

            $batchIndex++;
        }

        return $uploaded;
    }

    /**
     * @return array<int, array{id: int, url: string, fileName: string, isCover: bool, sortOrder: int}>
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     * @throws \RuntimeException when media doesn't belong to the product
     */
    public function setCover(int $productId, int $mediaId): array
    {
        $this->products->findByIdOrFail($productId);

        if (! $this->media->existsOnProduct($productId, $mediaId)) {
            throw new \RuntimeException('Media not found for this product');
        }

        $this->media->setCover($productId, $mediaId);

        $product = $this->products->findByIdOrFail($productId, ['media']);

        return $product->media->map(fn (Media $m) => [
            'id' => $m->id,
            'url' => rtrim(config('app.url'), '/').'/'.ltrim($m->url, '/'),
            'fileName' => $m->file_name,
            'isCover' => (bool) $m->pivot->is_cover,
            'sortOrder' => (int) $m->pivot->sort_order,
        ])->values()->toArray();
    }

    private function storeFile(UploadedFile $file, int $productId): array
    {
        $productDir = public_path("uploads/images/{$productId}");

        if (! is_dir($productDir)) {
            mkdir($productDir, 0755, true);
        }

        $uniqueName = uniqid().'_'.$file->getClientOriginalName();
        $file->move($productDir, $uniqueName);

        $fullPath = "{$productDir}/{$uniqueName}";
        $imageSize = @getimagesize($fullPath);

        return [
            'type' => 'image',
            'file_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'file_size' => filesize($fullPath),
            'url' => "/uploads/images/{$productId}/{$uniqueName}",
            'width' => $imageSize ? $imageSize[0] : null,
            'height' => $imageSize ? $imageSize[1] : null,
        ];
    }
}
