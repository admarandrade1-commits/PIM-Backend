<?php

declare(strict_types=1);

namespace Domains\Pricing\Models;

use Domains\Product\Models\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceHistory extends Model
{
    public $timestamps = false;

    protected $table = 'price_history';

    protected $fillable = [
        'product_id',
        'recorded_at',
        'sale_price',
        'cost_price',
        'competitors',
    ];

    protected $casts = [
        'competitors' => 'array',
        'recorded_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
