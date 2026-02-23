<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_products_array(): void
    {
        Product::factory()->count(3)->create();

        $response = $this->getJson('/api/products');

        $response->assertStatus(200)
                 ->assertJsonIsArray();
    }

    public function test_index_filters_by_status(): void
    {
        Product::factory()->create(['status' => 'active']);
        Product::factory()->create(['status' => 'draft']);

        $response = $this->getJson('/api/products?status=active');

        $response->assertStatus(200);
        $this->assertCount(1, $response->json());
    }

    public function test_show_returns_product(): void
    {
        $product = Product::factory()->create();

        $response = $this->getJson("/api/products/{$product->id}");

        $response->assertStatus(200)
                 ->assertJsonPath('id', (string) $product->id);
    }

    public function test_show_returns_404_for_unknown_product(): void
    {
        $response = $this->getJson('/api/products/99999');

        $response->assertStatus(404)
                 ->assertJsonPath('error', 'Product not found');
    }

    public function test_update_changes_status(): void
    {
        $product = Product::factory()->create(['status' => 'draft']);

        $response = $this->putJson("/api/products/{$product->id}", [
            'status' => 'active',
        ]);

        $response->assertStatus(200)
                 ->assertJsonPath('isActive', true);

        $this->assertDatabaseHas('products', ['id' => $product->id, 'status' => 'active']);
    }

    public function test_update_rejects_invalid_status(): void
    {
        $product = Product::factory()->create();

        $response = $this->putJson("/api/products/{$product->id}", [
            'status' => 'invalid_status',
        ]);

        $response->assertStatus(422);
    }

    public function test_price_history_returns_empty_array(): void
    {
        $product = Product::factory()->create();

        $response = $this->getJson("/api/products/{$product->id}/price-history");

        $response->assertStatus(200)
                 ->assertJsonCount(0);
    }
}
