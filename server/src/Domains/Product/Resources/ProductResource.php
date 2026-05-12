<?php

declare(strict_types=1);

namespace Domains\Product\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $_request): array
    {
        // Primera variante (o null si el producto no tiene ninguna)
        $variant = $this->variants->first();

        // Oferta ganadora de la primera variante (fallback: menor coste si no hay winner)
        $winnerOffer = $variant?->supplierOffers->firstWhere('is_winner', true)
            ?? $variant?->supplierOffers->sortBy('cost')->first();

        // Stock total desde la oferta ganadora
        $stock = $winnerOffer ? (int) $winnerOffer->stock : 0;

        // Categoría primaria (pivot is_primary=true tiene prioridad, si no la primera disponible)
        $primaryCategory = $this->categories
            ->first(fn ($c) => (bool) $c->pivot->is_primary)
            ?? $this->categories->first();
        $categoryName = $primaryCategory?->translations
            ->firstWhere('locale', 'es')?->name
            ?? $primaryCategory?->translations->first()?->name
            ?? '';

        // supplierPricing: todas las ofertas de la primera variante
        $supplierPricing = $variant?->supplierOffers->map(fn ($offer) => [
            'supplier' => $offer->supplier->name,
            'cost' => (float) $offer->cost,
            'price' => $offer->price !== null ? (float) $offer->price : null,
            'stock' => (int) $offer->stock,
            'deliveryDays' => $offer->delivery_days,
            'isWinner' => (bool) $offer->is_winner,
            'score' => $offer->score !== null ? (float) $offer->score : null,
        ])->toArray() ?? [];

        // hasCompetitorLowerPrice: alguna oferta no ganadora tiene coste menor que el ganador
        $winnerCost = $winnerOffer !== null ? (float) $winnerOffer->cost : PHP_FLOAT_MAX;
        $hasCompetitorLowerPrice = $variant?->supplierOffers
            ->where('is_winner', false)
            ->filter(fn ($o) => (float) $o->cost < $winnerCost)
            ->isNotEmpty() ?? false;

        // descriptions: todas las traducciones del producto indexadas por locale
        $descriptions = [];
        foreach ($this->translations as $t) {
            $descriptions[$t->locale] = [
                'title' => $t->name,
                'description' => $t->description ?? '',
            ];
        }

        $coverMedia = $this->media->firstWhere('pivot.is_cover', true) ?? $this->media->first();

        return [
            'id' => (string) $this->id,
            'sku' => $variant?->sku ?? $this->sku,
            'ean' => $variant?->barcode ?? '',
            'name' => $this->translations->firstWhere('locale', 'es')?->name
                                            ?? $this->translations->first()?->name
                                            ?? '',
            'brand' => $this->brand?->name ?? '',
            'category' => $categoryName,
            'thumbnail' => $coverMedia ? self::absoluteUrl($coverMedia->url) : null,
            'mainSupplier' => $winnerOffer?->supplier?->name ?? '',
            'costPrice' => $winnerOffer !== null ? (float) $winnerOffer->cost : 0.0,
            'salePrice' => $this->price !== null ? (float) $this->price : 0.0,
            'salePriceMode' => $this->sale_price_mode ?? 'auto',
            'stock' => $stock,
            'stockLevel' => self::getStockLevel($stock),
            'isActive' => $this->status === 'active',
            'status' => $this->status,
            'hasCompetitorLowerPrice' => $hasCompetitorLowerPrice,
            'weight' => $variant?->weight_grams !== null
                                            ? round($variant->weight_grams / 1000, 3)
                                            : 0.0,
            'supplierPricing' => $supplierPricing,
            'platform' => ($this->attributes ?? [])['platform'] ?? null,
            'specs' => $this->attributes ?? (object) [],
            'descriptions' => $descriptions,
            'price' => $this->price !== null ? (float) $this->price : 0.00,
            'pricingMode' => $this->pricing_mode,
            'groupKey' => $this->group_key,
            'createdAt' => $this->created_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
            'media' => $this->whenLoaded('media', function () {
                return $this->media->map(fn ($m) => [
                    'id' => $m->id,
                    'url' => self::absoluteUrl($m->url),
                    'fileName' => $m->file_name,
                    'isCover' => (bool) $m->pivot->is_cover,
                    'sortOrder' => (int) $m->pivot->sort_order,
                ])->values()->toArray();
            }, []),
            'variants' => $this->whenLoaded('variants', fn () =>
                $this->variants->map(function ($v) {
                    $winnerOffers = $v->supplierOffers->where('is_winner', true);
                    $variantStock = $winnerOffers->sum('stock');

                    return [
                        'id'              => $v->id,
                        'sku'             => $v->sku,
                        'ean'             => $v->barcode,
                        'options'         => $v->options ?? (object) [],
                        'weightKg'        => $v->weight_grams ? round($v->weight_grams / 1000, 3) : null,
                        'stock'           => $variantStock,
                        'stockLevel'      => self::getStockLevel((int) $variantStock),
                        'calculatedPrice' => $v->calculated_price !== null ? (float) $v->calculated_price : null,
                        'supplierPricing' => $v->supplierOffers->map(fn ($so) => [
                            'supplier'     => $so->supplier->name,
                            'cost'         => (float) $so->cost,
                            'price'        => $so->price !== null ? (float) $so->price : null,
                            'stock'        => (int) $so->stock,
                            'deliveryDays' => $so->delivery_days,
                            'isWinner'     => (bool) $so->is_winner,
                            'score'        => $so->score !== null ? (float) $so->score : null,
                        ])->values()->toArray(),
                    ];
                })->values()->toArray()
            ),
        ];
    }

    private static function absoluteUrl(string $url): string
    {
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        return rtrim(config('app.url'), '/').'/'.ltrim($url, '/');
    }

    private static function getStockLevel(int $stock): string
    {
        if ($stock === 0) {
            return 'none';
        }
        if ($stock < 10) {
            return 'low';
        }
        if ($stock < 50) {
            return 'medium';
        }

        return 'high';
    }
}
