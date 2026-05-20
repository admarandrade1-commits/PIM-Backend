<?php

declare(strict_types=1);

namespace Domains\Pricing\Repositories\Eloquent;

use Domains\Pricing\Models\SupplierOffer;
use Domains\Pricing\Repositories\Contracts\SupplierOfferRepositoryInterface;
use Illuminate\Support\Facades\DB;

final class EloquentSupplierOfferRepository implements SupplierOfferRepositoryInterface
{
    public function upsert(int $variantId, int $supplierId, array $data): SupplierOffer
    {
        return SupplierOffer::updateOrCreate(
            ['variant_id' => $variantId, 'supplier_id' => $supplierId],
            $data
        );
    }

    public function clearWinners(int $variantId): void
    {
        SupplierOffer::where('variant_id', $variantId)->update(['is_winner' => false]);
    }

    public function setWinner(int $offerId): void
    {
        SupplierOffer::where('id', $offerId)->update(['is_winner' => true]);
    }

    public function setWinnerBySupplierName(int $variantId, string $supplierName): void
    {
        SupplierOffer::where('variant_id', $variantId)
            ->whereHas('supplier', fn ($q) => $q->where('name', $supplierName))
            ->first()?->update(['is_winner' => true]);
    }

    public function updateWinner(int $variantId, array $data): void
    {
        SupplierOffer::where('variant_id', $variantId)
            ->where('is_winner', true)
            ->update($data);
    }

    public function findWinner(int $variantId): ?SupplierOffer
    {
        return SupplierOffer::where('variant_id', $variantId)
            ->where('is_winner', true)
            ->first();
    }

    public function findBestOffer(int $variantId): ?SupplierOffer
    {
        return $this->findWinner($variantId)
            ?? SupplierOffer::where('variant_id', $variantId)
                ->orderBy('cost')
                ->first();
    }

    /**
     * Recalculate winners using raw SQL window functions (performance-critical).
     * Only processes products with pricing_mode = 'auto'.
     * Criterion: lowest cost with stock > 0; stock as tiebreaker.
     *
     * @return int[]
     */
    public function recalculateWinners(int $supplierId): array
    {
        $affectedProductIds = DB::table('supplier_offers')
            ->join('variants', 'variants.id', '=', 'supplier_offers.variant_id')
            ->join('products', 'products.id', '=', 'variants.product_id')
            ->where('supplier_offers.supplier_id', $supplierId)
            ->where('products.pricing_mode', 'auto')
            ->distinct()
            ->pluck('products.id')
            ->toArray();

        DB::transaction(function () use ($supplierId): void {
            DB::statement("
                UPDATE supplier_offers so
                SET is_winner = FALSE
                FROM variants v
                JOIN products p ON p.id = v.product_id
                WHERE so.variant_id = v.id
                  AND p.pricing_mode = 'auto'
                  AND EXISTS (
                      SELECT 1 FROM supplier_offers so2
                      WHERE so2.variant_id = v.id
                        AND so2.supplier_id = ?
                  )
            ", [$supplierId]);

            DB::statement("
                WITH ranked AS (
                    SELECT
                        so.id,
                        ROW_NUMBER() OVER (
                            PARTITION BY so.variant_id
                            ORDER BY so.cost ASC, so.stock DESC
                        ) AS rnk
                    FROM supplier_offers so
                    JOIN variants v ON v.id = so.variant_id
                    JOIN products p ON p.id = v.product_id
                    WHERE p.pricing_mode = 'auto'
                      AND so.stock > 0
                      AND EXISTS (
                          SELECT 1 FROM supplier_offers so2
                          WHERE so2.variant_id = v.id
                            AND so2.supplier_id = ?
                      )
                )
                UPDATE supplier_offers
                SET is_winner = TRUE
                FROM ranked
                WHERE supplier_offers.id = ranked.id
                  AND ranked.rnk = 1
            ", [$supplierId]);
        });

        return $affectedProductIds;
    }

    public function zeroStockForMissingOffers(int $supplierId, \DateTimeInterface $importStartedAt): int
    {
        return SupplierOffer::where('supplier_id', $supplierId)
            ->where(function ($query) use ($importStartedAt): void {
                $query->whereNull('fetched_at')
                    ->orWhere('fetched_at', '<', $importStartedAt);
            })
            ->where('stock', '>', 0)
            ->update(['stock' => 0, 'is_winner' => false]);
    }
}
