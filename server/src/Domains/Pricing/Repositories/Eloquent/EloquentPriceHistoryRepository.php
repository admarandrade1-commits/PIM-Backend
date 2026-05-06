<?php

declare(strict_types=1);

namespace Domains\Pricing\Repositories\Eloquent;

use Domains\Pricing\Models\PriceHistory;
use Domains\Pricing\Repositories\Contracts\PriceHistoryRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

final class EloquentPriceHistoryRepository implements PriceHistoryRepositoryInterface
{
    public function findByProduct(int $productId, int $limit = 15): Collection
    {
        return PriceHistory::where('product_id', $productId)
            ->orderBy('recorded_at', 'asc')
            ->limit($limit)
            ->get();
    }

    public function findLatest(int $productId): ?PriceHistory
    {
        return PriceHistory::where('product_id', $productId)
            ->orderBy('recorded_at', 'desc')
            ->first();
    }

    public function hasPriceChangedSince(int $productId, \Carbon\Carbon $since): bool
    {
        $baseline = PriceHistory::where('product_id', $productId)
            ->where('recorded_at', '<=', $since)
            ->orderBy('recorded_at', 'desc')
            ->value('sale_price');

        if ($baseline === null) {
            return false;
        }

        $latest = PriceHistory::where('product_id', $productId)
            ->where('recorded_at', '>', $since)
            ->orderBy('recorded_at', 'desc')
            ->value('sale_price');

        return $latest !== null && (float) $latest !== (float) $baseline;
    }
}
