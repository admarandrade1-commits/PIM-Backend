<?php

declare(strict_types=1);

namespace Domains\Product\Services;

use Domains\Pricing\Repositories\Contracts\SupplierOfferRepositoryInterface;
use Domains\Pricing\Services\SalePriceCalculator;
use Domains\Product\Models\Product;
use Domains\Product\Repositories\Contracts\ProductRepositoryInterface;
use Domains\Shared\Repositories\Contracts\TranslationRepositoryInterface;
use Illuminate\Support\Str;

final class ProductService
{
    private const SUPPORTED_LOCALES = ['es', 'en', 'fr'];

    private const WITH_SHOW = [
        'translations',
        'brand',
        'variants.supplierOffers.supplier',
        'categories.translations',
        'media',
    ];

    /** Eager-load for list view: cover media only for performance */
    private function withIndex(): array
    {
        return [
            'translations',
            'brand',
            'variants.supplierOffers.supplier',
            'categories.translations',
            'media' => fn ($q) => $q->wherePivot('is_cover', true)
                ->orderBy('product_media.sort_order'),
        ];
    }

    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly TranslationRepositoryInterface $translations,
        private readonly SupplierOfferRepositoryInterface $supplierOffers,
        private readonly SlugService $slugService,
        private readonly SalePriceCalculator $salePriceCalculator,
    ) {}

    public function findOrFail(int $id): Product
    {
        return $this->products->findByIdOrFail($id, self::WITH_SHOW);
    }

    public function listWithFilters(array $filters, int $perPage, int $page): array
    {
        return $this->products->paginatedWithFilters($filters, $this->withIndex(), $perPage, $page);
    }

    public function update(int $id, array $data): Product
    {
        $product = $this->products->findByIdOrFail($id);

        $fillable = $this->buildFillable($product, $data);

        if (! empty($fillable)) {
            $this->products->updateById($id, $fillable);
            $product = $this->products->findByIdOrFail($id);
        }

        if (! empty($data['descriptions']) && is_array($data['descriptions'])) {
            $this->updateTranslations($product->id, $data['descriptions']);
        }

        if (
            isset($data['pricing_mode']) && $data['pricing_mode'] === 'manual'
            && isset($data['winner_supplier_name'])
        ) {
            $this->setManualWinner($product, $data['winner_supplier_name']);
        }

        if (isset($data['cost_price']) || isset($data['sale_price'])) {
            $this->updateWinnerPricing($product, $data);
        }

        return $this->products->findByIdOrFail($id, self::WITH_SHOW);
    }

    private function buildFillable(Product $product, array $data): array
    {
        $fillable = [];

        if (isset($data['status'])) {
            $fillable['status'] = $data['status'];
        }

        if (isset($data['pricing_mode'])) {
            $fillable['pricing_mode'] = $data['pricing_mode'];
        }

        if (isset($data['attributes']) && is_array($data['attributes'])) {
            $current = $product->attributes ?? [];
            $fillable['attributes'] = [...$current, ...$data['attributes']];
        }

        return $fillable;
    }

    private function updateTranslations(int $productId, array $descriptions): void
    {
        foreach ($descriptions as $locale => $desc) {
            if (! in_array($locale, self::SUPPORTED_LOCALES, true)) {
                continue;
            }

            if ($this->translations->productTranslationExists($productId, $locale)) {
                $update = [];
                if (isset($desc['title'])) {
                    $update['name'] = $desc['title'];
                }
                if (isset($desc['description'])) {
                    $update['description'] = $desc['description'];
                }
                if (! empty($update)) {
                    $this->translations->updateProductTranslation($productId, $locale, $update);
                }
            } else {
                $name = $desc['title'] ?? '';
                $slug = $this->slugService->uniqueSlug(
                    'product_translations',
                    Str::slug($name).'-'.$productId.'-'.$locale,
                    'slug',
                    ['locale' => $locale]
                );
                $this->translations->upsertProductTranslation(
                    $productId,
                    $locale,
                    $name,
                    $slug,
                    $desc['description'] ?? null
                );
            }
        }
    }

    private function setManualWinner(Product $product, string $supplierName): void
    {
        $variant = $product->variants()->first();
        if ($variant === null) {
            return;
        }

        $this->supplierOffers->clearWinners($variant->id);
        $this->supplierOffers->setWinnerBySupplierName($variant->id, $supplierName);
    }

    private function updateWinnerPricing(Product $product, array $data): void
    {
        if (isset($data['cost_price'])) {
            $variant = $product->variants()->first();
            if ($variant !== null) {
                $this->supplierOffers->updateWinner($variant->id, ['cost' => $data['cost_price']]);
            }
        }

        if (isset($data['sale_price'])) {
            $this->products->updateById($product->id, [
                'price'           => $data['sale_price'],
                'sale_price_mode' => 'manual',
            ]);
        }
    }

    public function resetSalePriceToAuto(int $id): Product
    {
        $product = $this->products->findByIdOrFail($id);
        $variant = $product->variants()->first();

        // findBestOffer: winner first, cheapest offer as fallback (handles stock=0 edge case)
        $bestOffer = $variant !== null
            ? $this->supplierOffers->findBestOffer($variant->id)
            : null;

        $newPrice = $bestOffer !== null
            ? $this->salePriceCalculator->calculate((float) $bestOffer->cost)
            : null;

        $this->products->updateById($id, [
            'price'           => $newPrice,
            'sale_price_mode' => 'auto',
        ]);

        return $this->products->findByIdOrFail($id, self::WITH_SHOW);
    }
}
