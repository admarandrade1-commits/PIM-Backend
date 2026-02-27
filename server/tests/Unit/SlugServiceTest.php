<?php

declare(strict_types=1);

namespace Tests\Unit;

use Domains\Catalog\Models\Brand;
use Domains\Product\Services\SlugService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlugServiceTest extends TestCase
{
    use RefreshDatabase;

    private SlugService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SlugService();
    }

    public function test_returns_base_slug_when_no_collision(): void
    {
        $result = $this->service->uniqueSlug('brands', 'mi-marca');
        $this->assertSame('mi-marca', $result);
    }

    public function test_appends_counter_on_collision(): void
    {
        Brand::factory()->create(['slug' => 'mi-marca']);

        $result = $this->service->uniqueSlug('brands', 'mi-marca');
        $this->assertSame('mi-marca-2', $result);
    }

    public function test_increments_counter_for_multiple_collisions(): void
    {
        Brand::factory()->create(['slug' => 'mi-marca']);
        Brand::factory()->create(['slug' => 'mi-marca-2']);

        $result = $this->service->uniqueSlug('brands', 'mi-marca');
        $this->assertSame('mi-marca-3', $result);
    }
}
