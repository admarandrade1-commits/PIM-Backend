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
        Schema::create('variant_translations', function (Blueprint $table): void {
            $table->unsignedBigInteger('variant_id');
            $table->string('locale', 5);
            $table->string('name', 500)->nullable();
            $table->text('description')->nullable();

            $table->primary(['variant_id', 'locale']);
            $table->foreign('variant_id')->references('id')->on('variants')->cascadeOnDelete();
        });

        DB::statement('CREATE INDEX idx_variant_translations_variant_id ON variant_translations(variant_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('variant_translations');
    }
};
