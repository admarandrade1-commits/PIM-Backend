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
        Schema::create('category_translations', function (Blueprint $table): void {
            $table->unsignedBigInteger('category_id');
            $table->string('locale', 5);
            $table->string('name', 255);
            $table->string('slug', 255);

            $table->primary(['category_id', 'locale']);
            $table->unique(['slug', 'locale'], 'uq_category_translations_slug_locale');
            $table->foreign('category_id')->references('id')->on('categories')->cascadeOnDelete();
        });

        DB::statement('CREATE INDEX idx_category_translations_category_id ON category_translations(category_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('category_translations');
    }
};
