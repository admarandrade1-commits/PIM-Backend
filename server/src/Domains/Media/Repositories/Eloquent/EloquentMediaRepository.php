<?php
declare(strict_types=1);
namespace Domains\Media\Repositories\Eloquent;
use Domains\Media\Models\Media;
use Domains\Media\Repositories\Contracts\MediaRepositoryInterface;
use Illuminate\Support\Facades\DB;
final class EloquentMediaRepository implements MediaRepositoryInterface
{
    public function findByUrl(string $url): ?Media
    {
        return Media::where('url', $url)->first();
    }
    public function create(array $data): Media
    {
        return Media::create($data);
    }
    public function attachToProduct(int $productId, int $mediaId, bool $isCover, int $sortOrder, ?int $variantId = null): void
    {
        DB::table('product_media')->insertOrIgnore([
            'product_id' => $productId,
            'media_id'   => $mediaId,
            'variant_id' => $variantId,
            'is_cover'   => $isCover,
            'sort_order' => $sortOrder,
        ]);
    }
    public function maxSortOrder(int $productId): int
    {
        return (int) (DB::table('product_media')
            ->where('product_id', $productId)
            ->max('sort_order') ?? -1);
    }
    public function existsOnProduct(int $productId, int $mediaId): bool
    {
        return DB::table('product_media')
            ->where('product_id', $productId)
            ->where('media_id', $mediaId)
            ->exists();
    }
    public function setCover(int $productId, int $mediaId): void
    {
        DB::transaction(function () use ($productId, $mediaId): void {
            DB::table('product_media')
                ->where('product_id', $productId)
                ->update(['is_cover' => false]);
            DB::table('product_media')
                ->where('product_id', $productId)
                ->where('media_id', $mediaId)
                ->update(['is_cover' => true]);
        });
    }
    public function detachAllFromProduct(int $productId): void
    {
        DB::table('product_media')->where('product_id', $productId)->delete();
    }
}
