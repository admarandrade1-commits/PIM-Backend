<?php

declare(strict_types=1);

namespace Database\Factories;

use Domains\Catalog\Models\Brand;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class BrandFactory extends Factory
{
    protected $model = Brand::class;

    public function definition(): array
    {
        $name = $this->faker->company();
        return [
            'name'      => $name,
            'slug'      => Str::slug($name) . '-' . $this->faker->unique()->randomNumber(4),
            'logo_url'  => null,
            'is_active' => true,
        ];
    }
}
