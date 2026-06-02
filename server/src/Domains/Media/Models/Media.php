<?php
declare(strict_types=1);
namespace Domains\Media\Models;
use Domains\Product\Models\Product;
use Domains\Product\Models\Variant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
class Media extends Model
{
    protected $table = 'media';
    public $timestamps = false;
    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;
    protected $fillable = [
        'variant_id',
        'type',
        'file_name',
        'mime_type',
        'file_size',
        'url',
        'width',
        'height',
    ];
    protected $casts = [
        'variant_id' => 'integer',
        'file_size'  => 'integer',
        'width'      => 'integer',
        'height'     => 'integer',
    ];
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_media')
            ->withPivot('variant_id', 'is_cover', 'sort_order');
    }
    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class);
    }
}
