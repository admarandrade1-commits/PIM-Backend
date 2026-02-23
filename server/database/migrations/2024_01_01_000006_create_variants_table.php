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
        Schema::create('variants', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->string('sku', 100)->unique('uq_variants_sku');
            $table->string('barcode', 64)->nullable();
            $table->jsonb('options')->nullable();
            $table->jsonb('attributes')->nullable();
            $table->integer('weight_grams')->nullable();
            $table->smallInteger('sort_order')->default(0);
            $table->string('status', 20)->default('active');
            $table->timestampsTz();

            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });

        DB::statement("ALTER TABLE variants ADD CONSTRAINT chk_variants_status CHECK (status IN ('active','inactive'))");
        DB::statement('CREATE INDEX idx_variants_product_id ON variants(product_id)');
        DB::statement('CREATE INDEX idx_variants_barcode ON variants(barcode) WHERE barcode IS NOT NULL');
        DB::statement('CREATE INDEX idx_variants_options ON variants USING GIN (options) WHERE options IS NOT NULL');
        DB::statement('CREATE INDEX idx_variants_attributes ON variants USING GIN (attributes) WHERE attributes IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('variants');
    }
};
