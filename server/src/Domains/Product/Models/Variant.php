<?php

declare(strict_types=1);

namespace Domains\Product\Models;

use Domains\Pricing\Models\SupplierOffer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Variant extends Model
{
    protected $table = 'variants';

    protected $fillable = [
        'product_id',
        'sku',
        'barcode',
        'options',
        'attributes',
        'weight_grams',
        'sort_order',
        'status',
    ];

    protected $casts = [
        'options' => 'array',
        'attributes' => 'array',
        'weight_grams' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function supplierOffers(): HasMany
    {
        return $this->hasMany(SupplierOffer::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(VariantTranslation::class);
    }
}
