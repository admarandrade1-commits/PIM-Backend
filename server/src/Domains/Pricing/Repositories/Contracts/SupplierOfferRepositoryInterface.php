<?php

declare(strict_types=1);

namespace Domains\Pricing\Repositories\Contracts;

use Domains\Pricing\Models\SupplierOffer;

interface SupplierOfferRepositoryInterface
{
    public function upsert(int $variantId, int $supplierId, array $data): SupplierOffer;

    public function clearWinners(int $variantId): void;

    public function setWinner(int $offerId): void;

    public function setWinnerBySupplierName(int $variantId, string $supplierName): void;

    public function updateWinner(int $variantId, array $data): void;

    public function findWinner(int $variantId): ?SupplierOffer;

    /**
     * Returns the winner offer for a variant, or the cheapest offer as fallback
     * (e.g. when all stock is 0 and no winner has been assigned).
     */
    public function findBestOffer(int $variantId): ?SupplierOffer;

    /**
     * Recalculate winners for all variants affected by the supplier.
     * Only processes products with pricing_mode = 'auto'.
     * Returns affected product IDs for reindexing.
     *
     * @return int[]
     */
    public function recalculateWinners(int $supplierId): array;

    /**
     * Set stock = 0 on all offers from this supplier that were not updated
     * during the current import run (i.e. fetched_at < importStartedAt).
     * Returns the number of rows affected.
     */
    public function zeroStockForMissingOffers(int $supplierId, \DateTimeInterface $importStartedAt): int;
}
