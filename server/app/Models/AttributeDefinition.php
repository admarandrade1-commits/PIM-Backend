<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AttributeDefinition extends Model
{
    protected $table = 'attribute_definitions';

    protected $primaryKey = 'id';

    protected $keyType = 'int';

    public $incrementing = true;

    public $timestamps = false;

    protected $fillable = [
        'code',
        'name',
        'type',
        'options',
        'is_variant',
        'is_filterable',
        'sort_order',
    ];

    protected $casts = [
        'name'          => 'array',
        'options'       => 'array',
        'is_variant'    => 'boolean',
        'is_filterable' => 'boolean',
    ];
}
