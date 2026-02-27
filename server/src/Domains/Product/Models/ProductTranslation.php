<?php

declare(strict_types=1);

namespace Domains\Product\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductTranslation extends Model
{
    protected $table = 'product_translations';

    protected $primaryKey = ['product_id', 'locale'];

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'product_id',
        'locale',
        'name',
        'slug',
        'description',
        'short_description',
    ];

    public function getKeyName(): string|array
    {
        return $this->primaryKey;
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
