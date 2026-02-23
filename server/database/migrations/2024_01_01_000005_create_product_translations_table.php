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
        Schema::create('product_translations', function (Blueprint $table): void {
            $table->unsignedBigInteger('product_id');
            $table->string('locale', 5);
            $table->string('name', 500);
            $table->string('slug', 500);
            $table->text('description')->nullable();
            $table->text('short_description')->nullable();

            $table->primary(['product_id', 'locale']);
            $table->unique(['slug', 'locale'], 'uq_product_translations_slug_locale');
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
        });

        DB::statement('CREATE INDEX idx_product_translations_product_id ON product_translations(product_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('product_translations');
    }
};
