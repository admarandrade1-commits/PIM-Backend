<?php

declare(strict_types=1);

namespace Tests\Feature;

use Domains\Catalog\Models\Brand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BrandTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_only_active_brands(): void
    {
        Brand::factory()->create(['is_active' => true]);
        Brand::factory()->create(['is_active' => false]);

        $response = $this->getJson('/api/brands');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json());
    }

    public function test_index_returns_empty_array_when_no_brands(): void
    {
        $response = $this->getJson('/api/brands');

        $response->assertStatus(200)
                 ->assertJsonCount(0);
    }
}
