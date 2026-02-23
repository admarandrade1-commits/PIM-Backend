<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\Media;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

final class MediaService
{
    public function uploadForProduct(Product $product, array $files): array
    {
        $uploaded = [];

        foreach ($files as $file) {
            $mediaData = $this->storeFile($file, $product->id);
            $media     = Media::create($mediaData);

            $maxSort = DB::table('product_media')
                ->where('product_id', $product->id)
                ->max('sort_order') ?? -1;

            $sortOrder = $maxSort + 1;

            $product->media()->attach($media->id, [
                'is_cover'   => false,
                'sort_order' => $sortOrder,
            ]);

            $uploaded[] = [
                'id'        => $media->id,
                'url'       => $media->url,
                'fileName'  => $media->file_name,
                'isCover'   => false,
                'sortOrder' => $sortOrder,
            ];
        }

        return $uploaded;
    }

    private function storeFile(UploadedFile $file, int $productId): array
    {
        $productDir = public_path("uploads/images/{$productId}");

        if (!is_dir($productDir)) {
            mkdir($productDir, 0755, true);
        }

        $uniqueName = uniqid() . '_' . $file->getClientOriginalName();
        $file->move($productDir, $uniqueName);

        $fullPath  = "{$productDir}/{$uniqueName}";
        $imageSize = @getimagesize($fullPath);

        return [
            'type'      => 'image',
            'file_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType(),
            'file_size' => filesize($fullPath),
            'url'       => "/uploads/images/{$productId}/{$uniqueName}",
            'width'     => $imageSize ? $imageSize[0] : null,
            'height'    => $imageSize ? $imageSize[1] : null,
        ];
    }
}
