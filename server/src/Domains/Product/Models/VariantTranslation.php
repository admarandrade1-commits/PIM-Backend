<?php

declare(strict_types=1);

namespace Domains\Product\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VariantTranslation extends Model
{
    protected $table = 'variant_translations';

    protected $primaryKey = ['variant_id', 'locale'];

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'variant_id',
        'locale',
        'name',
        'description',
    ];

    public function getKeyName(): string|array
    {
        return $this->primaryKey;
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class);
    }
}
