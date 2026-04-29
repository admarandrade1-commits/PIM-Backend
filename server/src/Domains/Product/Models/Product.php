<?php

declare(strict_types=1);

namespace Domains\Product\Models;

use Database\Factories\ProductFactory;
use Domains\Catalog\Models\Brand;
use Domains\Catalog\Models\Category;
use Domains\Media\Models\Media;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Scout\Searchable;

class Product extends Model
{
    use HasFactory, Searchable;

    protected static function newFactory(): ProductFactory
    {
        return ProductFactory::new();
    }

    protected $table = 'products';

    protected $fillable = [
        'brand_id',
        'sku',
        'group_key',
        'attributes',
        'pricing_mode',
        'price',
        'sale_price_mode',
        'status',
    ];

    protected $casts = [
        'attributes' => 'array',
        'price' => 'decimal:2',
    ];

    const CREATED_AT = 'created_at';

    const UPDATED_AT = 'updated_at';

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ProductTranslation::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(Variant::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'product_categories')
            ->withPivot('is_primary');
    }

    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'product_media')
            ->withPivot('variant_id', 'is_cover', 'sort_order')
            ->orderBy('product_media.sort_order');
    }

    public function toSearchableArray(): array
    {
        $variant = $this->variants->first();
        $winnerOffer = $variant?->supplierOffers->firstWhere('is_winner', true)
            ?? $variant?->supplierOffers->sortBy('cost')->first();

        return [
            'id' => $this->id,
            'name' => $this->translations->pluck('name')->filter()->implode(' '),
            'sku' => $this->sku,
            'eans' => $this->variants->pluck('barcode')->filter()->values()->toArray(),
            'brand' => $this->brand?->name ?? '',
            'brand_slug' => $this->brand?->slug ?? '',
            'category_slugs' => $this->categories
                ->flatMap(fn ($c) => $c->translations->pluck('slug'))
                ->filter()->values()->toArray(),
            'supplier_codes' => $this->variants
                ->flatMap(fn ($v) => $v->supplierOffers->map(fn ($o) => $o->supplier->code))
                ->filter()->unique()->values()->toArray(),
            'supplier_ids' => $this->variants
                ->flatMap(fn ($v) => $v->supplierOffers->pluck('supplier_id'))
                ->filter()->unique()->values()->toArray(),
            'status' => $this->status,
            'cost' => $winnerOffer ? (float) $winnerOffer->cost : null,
            'stock' => $winnerOffer ? (int) $winnerOffer->stock : 0,
            'has_images' => $this->media->isNotEmpty(),
        ];
    }
}
