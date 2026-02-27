<?php

declare(strict_types=1);

namespace Database\Factories;

use Domains\Pricing\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    public function definition(): array
    {
        return [
            'code'           => $this->faker->unique()->lexify('SUP-????'),
            'name'           => $this->faker->company(),
            'api_type'       => 'csv',
            'api_config'     => [],
            'rate_limit_rpm' => null,
            'reliability'    => 1.00,
            'is_active'      => true,
        ];
    }
}
