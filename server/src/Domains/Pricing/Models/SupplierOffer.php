<?php

declare(strict_types=1);

namespace Domains\Pricing\Models;

use Domains\Product\Models\Variant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierOffer extends Model
{
    protected $table = 'supplier_offers';

    protected $fillable = [
        'variant_id',
        'supplier_id',
        'supplier_sku',
        'cost',
        'price',
        'currency',
        'stock',
        'delivery_days',
        'url',
        'is_winner',
        'score',
        'fetched_at',
    ];

    protected $casts = [
        'cost' => 'decimal:2',
        'price' => 'decimal:2',
        'is_winner' => 'boolean',
        'score' => 'decimal:3',
        'stock' => 'integer',
    ];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }
}
