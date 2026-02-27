<?php

declare(strict_types=1);

namespace Domains\Pricing\Models;

use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    use HasFactory;

    protected static function newFactory(): SupplierFactory
    {
        return SupplierFactory::new();
    }

    protected $table = 'suppliers';

    protected $fillable = [
        'code',
        'name',
        'api_type',
        'api_config',
        'rate_limit_rpm',
        'reliability',
        'is_active',
        'import_frequency',
    ];

    protected $casts = [
        'api_config' => 'array',
        'reliability' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function offers(): HasMany
    {
        return $this->hasMany(SupplierOffer::class);
    }
}
