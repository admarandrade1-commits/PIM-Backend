<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\Supplier;
use App\Models\Variant;
use App\Models\SupplierOffer;
use App\Services\Import\DTOs\NormalizedOffer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OfferProcessor
{
    public function __construct(
        private readonly WinnerCalculator $winnerCalculator,
    ) {}

    /**
     * @param NormalizedOffer[] $offers
     * @return array{processed: int, skipped: int, created: int}
     */
    public function process(string $supplierCode, array $offers): array
    {
        $supplier = Supplier::where('code', $supplierCode)->first();

        if ($supplier === null) {
            Log::channel('import')->error("[{$supplierCode}] Proveedor no encontrado en BD — abortando");
            return ['processed' => 0, 'skipped' => count($offers), 'created' => 0];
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
        $skipped   = 0; // sin barcode
        $created   = 0; // productos + variantes creados automáticamente

        DB::transaction(function () use ($offers, $supplier, &$variantMap, &$processed, &$skipped, &$created): void {
            foreach ($offers as $offer) {
                if ($offer->barcode === null) {
                    $skipped++;
                    continue;
                }

                // Si el barcode no existe, crear producto + variante en draft
                if (!isset($variantMap[$offer->barcode])) {
                    $variantId = $this->createProductFromOffer($offer);
                    $variantMap[$offer->barcode] = $variantId;
                    $created++;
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
                        'fetched_at'    => now(),
                    ]
                );

                $processed++;
            }
        });

        if ($processed > 0) {
            $this->winnerCalculator->recalculate($supplier->id);
        }

        Log::channel('import')->info(
            "[{$supplierCode}] Escritas: {$processed}, Creadas: {$created}, Sin barcode: {$skipped}"
        );

        return [
            'processed' => $processed,
            'skipped'   => $skipped,
            'created'   => $created,
        ];
    }

    /**
     * Crea un producto en estado draft a partir de una oferta de proveedor.
     * Sin brand, sin categoría — el admin los asigna después.
     */
    private function createProductFromOffer(NormalizedOffer $offer): int
    {
        // firstOrCreate es idempotente: si el SKU ya existe por un import anterior, reutiliza el producto
        $product = Product::firstOrCreate(
            ['sku' => $offer->supplierSku],
            [
                'brand_id'     => null,
                'attributes'   => [],
                'pricing_mode' => 'auto',
                'status'       => 'draft',
            ]
        );

        // Crear traducción solo si no existe ya (puede existir si el producto fue creado antes)
        $name = $offer->name ?? $offer->supplierSku;

        if (!DB::table('product_translations')->where('product_id', $product->id)->where('locale', 'es')->exists()) {
            DB::table('product_translations')->insert([
                'product_id' => $product->id,
                'locale'     => 'es',
                'name'       => $name,
                'slug'       => $this->uniqueSlug($name),
            ]);
        }

        // firstOrCreate para la variante también
        $variant = Variant::firstOrCreate(
            ['barcode' => $offer->barcode],
            [
                'product_id'   => $product->id,
                'sku'          => $offer->supplierSku,
                'options'      => null,
                'attributes'   => [],
                'weight_grams' => null,
                'sort_order'   => 0,
                'status'       => 'active',
            ]
        );

        return $variant->id;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i    = 1;

        while (DB::table('product_translations')->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
