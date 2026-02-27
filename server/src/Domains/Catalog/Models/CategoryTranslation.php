<?php

declare(strict_types=1);

namespace Domains\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CategoryTranslation extends Model
{
    protected $table = 'category_translations';

    protected $primaryKey = ['category_id', 'locale'];

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'category_id',
        'locale',
        'name',
        'slug',
    ];

    public function getKeyName(): string|array
    {
        return $this->primaryKey;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
