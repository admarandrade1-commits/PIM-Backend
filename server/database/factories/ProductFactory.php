<?php

declare(strict_types=1);

namespace Database\Factories;

use Domains\Product\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'brand_id'     => null,
            'sku'          => $this->faker->unique()->lexify('SKU-????????'),
            'attributes'   => [],
            'pricing_mode' => 'auto',
            'status'       => 'draft',
        ];
    }
}
