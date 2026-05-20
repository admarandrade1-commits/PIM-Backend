<?php

declare(strict_types=1);

namespace Tests\Feature;

use Domains\Pricing\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload_csv_stores_file_and_returns_metadata(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'products.csv',
            "sku,name,costPrice,stock,brand\nSKU001,Producto 1,10.00,5,MarcaA"
        );

        $response = $this->postJson('/api/import/upload-csv', [
            'file' => $file,
        ]);

        $response->assertStatus(200)
                 ->assertJsonStructure(['filename', 'original', 'size']);
    }

    public function test_upload_csv_rejects_non_csv_files(): void
    {
        $file = UploadedFile::fake()->create('document.pdf', 100);

        $response = $this->postJson('/api/import/upload-csv', [
            'file' => $file,
        ]);

        $response->assertStatus(422);
    }

    public function test_import_products_creates_products_from_csv(): void
    {
        $supplier = Supplier::factory()->create();

        $csvContent = "sku,name,costPrice,stock,brand\nSKU001,Producto 1,10.00,5,MarcaA";
        $file       = UploadedFile::fake()->createWithContent('products.csv', $csvContent);
        $upload     = $this->postJson('/api/import/upload-csv', ['file' => $file]);
        $filename   = $upload->json('filename');

        $response = $this->postJson('/api/import/products', [
            'filename'    => $filename,
            'supplier_id' => $supplier->id,
            'locale'      => 'es',
            'mappings'    => [
                ['sourceField' => 'sku',       'targetField' => 'sku'],
                ['sourceField' => 'name',      'targetField' => 'name'],
                ['sourceField' => 'costPrice', 'targetField' => 'costPrice'],
                ['sourceField' => 'stock',     'targetField' => 'stock'],
                ['sourceField' => 'brand',     'targetField' => 'brand'],
            ],
        ]);

        $response->assertStatus(200)
                 ->assertJsonPath('imported', 1)
                 ->assertJsonPath('updated', 0);

        $this->assertDatabaseHas('products', ['sku' => 'SKU001']);
        $this->assertDatabaseHas('brands', ['name' => 'MarcaA']);
    }

    public function test_import_zeros_stock_for_products_absent_from_csv(): void
    {
        $supplier = Supplier::factory()->create();

        // First import: two products
        $csvFirst = "sku,name,costPrice,stock,brand\nSKU001,Producto 1,10.00,5,MarcaA\nSKU002,Producto 2,20.00,3,MarcaA";
        $fileFirst = UploadedFile::fake()->createWithContent('first.csv', $csvFirst);
        $uploadFirst = $this->postJson('/api/import/upload-csv', ['file' => $fileFirst]);
        $this->postJson('/api/import/products', [
            'filename'    => $uploadFirst->json('filename'),
            'supplier_id' => $supplier->id,
            'locale'      => 'es',
            'mappings'    => [
                ['sourceField' => 'sku',       'targetField' => 'sku'],
                ['sourceField' => 'name',      'targetField' => 'name'],
                ['sourceField' => 'costPrice', 'targetField' => 'costPrice'],
                ['sourceField' => 'stock',     'targetField' => 'stock'],
                ['sourceField' => 'brand',     'targetField' => 'brand'],
            ],
        ]);

        $this->assertDatabaseHas('supplier_offers', ['stock' => 5]);
        $this->assertDatabaseHas('supplier_offers', ['stock' => 3]);

        // Second import: only SKU001 — SKU002 disappeared from the CSV
        $csvSecond = "sku,name,costPrice,stock,brand\nSKU001,Producto 1,10.00,5,MarcaA";
        $fileSecond = UploadedFile::fake()->createWithContent('second.csv', $csvSecond);
        $uploadSecond = $this->postJson('/api/import/upload-csv', ['file' => $fileSecond]);
        $this->postJson('/api/import/products', [
            'filename'    => $uploadSecond->json('filename'),
            'supplier_id' => $supplier->id,
            'locale'      => 'es',
            'mappings'    => [
                ['sourceField' => 'sku',       'targetField' => 'sku'],
                ['sourceField' => 'name',      'targetField' => 'name'],
                ['sourceField' => 'costPrice', 'targetField' => 'costPrice'],
                ['sourceField' => 'stock',     'targetField' => 'stock'],
                ['sourceField' => 'brand',     'targetField' => 'brand'],
            ],
        ]);

        $this->assertDatabaseHas('supplier_offers', ['stock' => 5]);
        $this->assertDatabaseHas('supplier_offers', ['stock' => 0]);
    }

    public function test_import_returns_404_for_nonexistent_file(): void
    {
        $supplier = Supplier::factory()->create();

        $response = $this->postJson('/api/import/products', [
            'filename'    => 'nonexistent_file.csv',
            'supplier_id' => $supplier->id,
            'mappings'    => [
                ['sourceField' => 'sku',       'targetField' => 'sku'],
                ['sourceField' => 'name',      'targetField' => 'name'],
                ['sourceField' => 'costPrice', 'targetField' => 'costPrice'],
                ['sourceField' => 'stock',     'targetField' => 'stock'],
                ['sourceField' => 'brand',     'targetField' => 'brand'],
            ],
        ]);

        $response->assertStatus(404);
    }
}
