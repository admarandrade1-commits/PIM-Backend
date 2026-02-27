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
}
