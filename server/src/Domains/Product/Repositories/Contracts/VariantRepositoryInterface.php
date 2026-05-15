<?php

declare(strict_types=1);

namespace Domains\Product\Repositories\Contracts;

use Domains\Product\Models\Variant;

interface VariantRepositoryInterface
{
    public function findById(int $id): ?Variant;

    public function findByIdWithOffers(int $id): ?Variant;

    public function findByBarcode(string $barcode): ?Variant;

    public function findBySku(string $sku): ?Variant;

    /** @return array<string, int> barcode => variant_id */
    public function mapBarcodeToId(array $barcodes): array;

    public function create(array $data): Variant;

    public function updateById(int $id, array $data): void;

    public function updateBySku(string $sku, array $data): void;

    /** Move all variants from one product to another */
    public function moveToProduct(int $fromProductId, int $toProductId): void;
}
