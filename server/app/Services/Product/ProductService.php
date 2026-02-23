<?php

declare(strict_types=1);

namespace App\Services\Product;

use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\SupplierOffer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ProductService
{
    private const SUPPORTED_LOCALES = ['es', 'en', 'fr'];
    private const WITH_INDEX = [
        'translations',
        'brand',
        'variants.supplierOffers.supplier',
        'categories.translations',
    ];
    private const WITH_SHOW = [
        'translations',
        'brand',
        'variants.supplierOffers.supplier',
        'categories.translations',
        'media',
    ];

    public function __construct(
        private readonly SlugService $slugService,
    ) {}

    public function list(array $filters): Collection
    {
        $query = Product::with(self::WITH_INDEX);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search): void {
                $q->whereHas('translations', fn($t) => $t->where('name', 'ILIKE', "%{$search}%"))
                  ->orWhereHas('variants', fn($v) => $v->where('sku', 'ILIKE', "%{$search}%")
                      ->orWhere('barcode', 'ILIKE', "%{$search}%"));
            });
        }

        if (!empty($filters['brand'])) {
            $query->whereHas('brand', fn($q) => $q->where('slug', $filters['brand']));
        }

        if (!empty($filters['category'])) {
            $query->whereHas(
                'categories.translations',
                fn($q) => $q->where('slug', $filters['category'])
            );
        }

        if (!empty($filters['supplier'])) {
            $query->whereHas(
                'variants.supplierOffers.supplier',
                fn($q) => $q->where('code', $filters['supplier'])
            );
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderBy('id')->get();
    }

    public function findOrFail(int $id): Product
    {
        return Product::with(self::WITH_SHOW)->findOrFail($id);
    }

    public function update(Product $product, array $data): Product
    {
        $fillable = $this->buildFillable($product, $data);

        if (!empty($fillable)) {
            $product->update($fillable);
        }

        if (!empty($data['descriptions']) && is_array($data['descriptions'])) {
            $this->updateTranslations($product, $data['descriptions']);
        }

        if (
            isset($data['pricing_mode']) && $data['pricing_mode'] === 'manual'
            && isset($data['winner_supplier_name'])
        ) {
            $this->setManualWinner($product, $data['winner_supplier_name']);
        }

        return $product->load(self::WITH_SHOW);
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

    private function updateTranslations(Product $product, array $descriptions): void
    {
        foreach ($descriptions as $locale => $desc) {
            if (!in_array($locale, self::SUPPORTED_LOCALES, true)) {
                continue;
            }

            $exists = ProductTranslation::where('product_id', $product->id)
                ->where('locale', $locale)
                ->exists();

            if ($exists) {
                $update = [];
                if (isset($desc['title'])) {
                    $update['name'] = $desc['title'];
                }
                if (isset($desc['description'])) {
                    $update['description'] = $desc['description'];
                }
                if (!empty($update)) {
                    ProductTranslation::where('product_id', $product->id)
                        ->where('locale', $locale)
                        ->update($update);
                }
            } else {
                $name = $desc['title'] ?? '';
                DB::table('product_translations')->insert([
                    'product_id'  => $product->id,
                    'locale'      => $locale,
                    'name'        => $name,
                    'slug'        => $this->slugService->uniqueSlug(
                        'product_translations',
                        Str::slug($name) . '-' . $product->id . '-' . $locale,
                        'slug',
                        ['locale' => $locale]
                    ),
                    'description' => $desc['description'] ?? null,
                ]);
            }
        }
    }

    private function setManualWinner(Product $product, string $supplierName): void
    {
        $variant = $product->variants()->first();
        if ($variant === null) {
            return;
        }

        SupplierOffer::where('variant_id', $variant->id)->update(['is_winner' => false]);

        SupplierOffer::where('variant_id', $variant->id)
            ->whereHas('supplier', fn($q) => $q->where('name', $supplierName))
            ->first()?->update(['is_winner' => true]);
    }
}
