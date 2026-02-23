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
        Schema::create('product_media', function (Blueprint $table): void {
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('media_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->boolean('is_cover')->default(false);
            $table->smallInteger('sort_order')->default(0);

            $table->primary(['product_id', 'media_id']);
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('media_id')->references('id')->on('media')->cascadeOnDelete();
            $table->foreign('variant_id')->references('id')->on('variants')->nullOnDelete();
        });

        DB::statement('CREATE INDEX idx_product_media_sort ON product_media(product_id, sort_order)');
    }

    public function down(): void
    {
        Schema::dropIfExists('product_media');
    }
};
