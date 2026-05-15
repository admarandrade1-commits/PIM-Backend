<?php

declare(strict_types=1);

namespace Domains\Product\Repositories\Eloquent;

use Domains\Product\Models\Variant;
use Domains\Product\Repositories\Contracts\VariantRepositoryInterface;

final class EloquentVariantRepository implements VariantRepositoryInterface
{
    public function findById(int $id): ?Variant
    {
        return Variant::find($id);
    }

    public function findByIdWithOffers(int $id): ?Variant
    {
        return Variant::with('supplierOffers')->find($id);
    }

    public function findByBarcode(string $barcode): ?Variant
    {
        return Variant::where('barcode', $barcode)->first();
    }

    public function findBySku(string $sku): ?Variant
    {
        return Variant::where('sku', $sku)->first();
    }

    public function mapBarcodeToId(array $barcodes): array
    {
        return Variant::whereIn('barcode', $barcodes)
            ->pluck('id', 'barcode')
            ->toArray();
    }

    public function create(array $data): Variant
    {
        return Variant::create($data);
    }

    public function updateById(int $id, array $data): void
    {
        Variant::where('id', $id)->update($data);
    }

    public function updateBySku(string $sku, array $data): void
    {
        Variant::where('sku', $sku)->update($data);
    }

    public function moveToProduct(int $fromProductId, int $toProductId): void
    {
        Variant::where('product_id', $fromProductId)
            ->update(['product_id' => $toProductId]);
    }
}
