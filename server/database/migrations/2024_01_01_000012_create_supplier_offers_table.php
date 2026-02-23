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
        Schema::create('supplier_offers', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('variant_id');
            $table->unsignedBigInteger('supplier_id');
            $table->string('supplier_sku', 100)->nullable();
            $table->decimal('cost', 10, 2);
            $table->decimal('price', 10, 2)->nullable();
            $table->string('currency', 3)->default('EUR');
            $table->integer('stock')->default(0);
            $table->smallInteger('delivery_days')->nullable();
            $table->string('url', 1024)->nullable();
            $table->boolean('is_winner')->default(false);
            $table->decimal('score', 5, 3)->nullable();
            $table->timestampTz('fetched_at')->nullable();
            $table->timestampsTz();

            $table->unique(['variant_id', 'supplier_id'], 'uq_supplier_offers_variant_supplier');
            $table->foreign('variant_id')->references('id')->on('variants')->cascadeOnDelete();
            $table->foreign('supplier_id')->references('id')->on('suppliers')->restrictOnDelete();
        });

        DB::statement('CREATE INDEX idx_supplier_offers_variant_id ON supplier_offers(variant_id)');
        DB::statement('CREATE INDEX idx_supplier_offers_winner ON supplier_offers(variant_id) WHERE is_winner = TRUE');
        DB::statement('CREATE INDEX idx_supplier_offers_supplier_id ON supplier_offers(supplier_id)');
        DB::statement('CREATE INDEX idx_supplier_offers_fetched_at ON supplier_offers(fetched_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_offers');
    }
};
