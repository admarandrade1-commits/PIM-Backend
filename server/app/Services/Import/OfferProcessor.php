<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\Models\Supplier;
use App\Models\Variant;
use App\Models\SupplierOffer;
use App\Services\Import\DTOs\NormalizedOffer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OfferProcessor
{
    public function __construct(
        private readonly WinnerCalculator $winnerCalculator,
    ) {}

    /**
     * @param NormalizedOffer[] $offers
     * @return array{processed: int, skipped: int}
     */
    public function process(string $supplierCode, array $offers): array
    {
        $supplier = Supplier::where('code', $supplierCode)->first();

        if ($supplier === null) {
            Log::channel('import')->error("[{$supplierCode}] Proveedor no encontrado en BD — abortando");
            return ['processed' => 0, 'skipped' => count($offers)];
        }

        // Precarga barcode → variant_id para evitar N+1
        $barcodes = collect($offers)
            ->map(fn(NormalizedOffer $o) => $o->barcode)
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        $variantMap = Variant::whereIn('barcode', $barcodes)
            ->pluck('id', 'barcode')
            ->toArray();

        $processed = 0; // ofertas escritas en BD (create o update)
        $skipped   = 0; // sin barcode o sin match en variants

        DB::transaction(function () use ($offers, $supplier, $variantMap, &$processed, &$skipped): void {
            foreach ($offers as $offer) {
                if ($offer->barcode === null || !isset($variantMap[$offer->barcode])) {
                    $skipped++;
                    continue;
                }

                SupplierOffer::updateOrCreate(
                    [
                        'variant_id'  => $variantMap[$offer->barcode],
                        'supplier_id' => $supplier->id,
                    ],
                    [
                        'supplier_sku'  => $offer->supplierSku,
                        'cost'          => $offer->cost,
                        'price'         => $offer->price,
                        'currency'      => $offer->currency,
                        'stock'         => $offer->stock,
                        'delivery_days' => $offer->deliveryDays,
                        'url'           => $offer->url,
                        // fetched_at se actualiza siempre: CleanupOffersCommand lo usa
                        // para detectar y limpiar ofertas que el proveedor ya no envía
                        'fetched_at'    => now(),
                    ]
                );

                $processed++;
            }
        });

        if ($processed > 0) {
            $this->winnerCalculator->recalculate($supplier->id);
        }

        Log::channel('import')->info("[{$supplierCode}] Escritas: {$processed}, Sin match: {$skipped}");

        return [
            'processed' => $processed,
            'skipped'   => $skipped,
        ];
    }
}
