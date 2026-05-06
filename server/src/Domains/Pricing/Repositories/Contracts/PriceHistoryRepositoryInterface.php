<?php

declare(strict_types=1);

namespace Domains\Pricing\Repositories\Contracts;

use Domains\Pricing\Models\PriceHistory;
use Illuminate\Database\Eloquent\Collection;

interface PriceHistoryRepositoryInterface
{
    /** @return Collection<int, PriceHistory> */
    public function findByProduct(int $productId, int $limit = 15): Collection;

    public function findLatest(int $productId): ?PriceHistory;

    public function hasPriceChangedSince(int $productId, \Carbon\Carbon $since): bool;
}
