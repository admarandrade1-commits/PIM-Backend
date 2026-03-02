<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grouping_dismissals', function (Blueprint $table): void {
            $table->unsignedBigInteger('product_id_a');
            $table->unsignedBigInteger('product_id_b');
            $table->timestampTz('dismissed_at')->useCurrent();

            $table->primary(['product_id_a', 'product_id_b']);

            $table->foreign('product_id_a')
                ->references('id')->on('products')
                ->cascadeOnDelete();

            $table->foreign('product_id_b')
                ->references('id')->on('products')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grouping_dismissals');
    }
};
