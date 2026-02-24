<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->string('sku', 100)->nullable()->unique('uq_products_sku');
            $table->jsonb('attributes')->default('{}');
            $table->string('pricing_mode', 10)->default('auto');
            $table->string('status', 20)->default('draft');
            $table->timestampsTz();

            $table->foreign('brand_id')->references('id')->on('brands')->nullOnDelete();
        });

        DB::statement("ALTER TABLE products ADD CONSTRAINT chk_products_pricing_mode CHECK (pricing_mode IN ('auto','manual'))");
        DB::statement("ALTER TABLE products ADD CONSTRAINT chk_products_status CHECK (status IN ('draft','active','inactive'))");
        DB::statement('CREATE INDEX idx_products_brand_id ON products(brand_id)');
        DB::statement("CREATE INDEX idx_products_status_active ON products(id) WHERE status = 'active'");
        DB::statement('CREATE INDEX idx_products_attributes ON products USING GIN (attributes)');
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
