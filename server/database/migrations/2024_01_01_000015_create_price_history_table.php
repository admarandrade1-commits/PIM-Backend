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
        Schema::create('price_history', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('product_id');
            $table->timestampTz('recorded_at')->useCurrent();
            $table->decimal('sale_price', 10, 2);
            $table->decimal('cost_price', 10, 2);
            $table->jsonb('competitors')->default('{}');

            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });

        DB::statement('CREATE INDEX idx_price_history_product_recorded ON price_history(product_id, recorded_at DESC)');
    }

    public function down(): void
    {
        Schema::dropIfExists('price_history');
    }
};
