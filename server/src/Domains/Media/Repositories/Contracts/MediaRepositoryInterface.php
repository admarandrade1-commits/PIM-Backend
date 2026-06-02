<?php
declare(strict_types=1);
namespace Domains\Media\Repositories\Contracts;
use Domains\Media\Models\Media;
interface MediaRepositoryInterface
{
    public function findByUrl(string $url): ?Media;
    public function create(array $data): Media;
    public function attachToProduct(int $productId, int $mediaId, bool $isCover, int $sortOrder, ?int $variantId = null): void;
    public function maxSortOrder(int $productId): int;
    public function existsOnProduct(int $productId, int $mediaId): bool;
    public function setCover(int $productId, int $mediaId): void;
    public function detachAllFromProduct(int $productId): void;
}
