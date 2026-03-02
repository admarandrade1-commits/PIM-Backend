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
        // 1. Eliminar columna variants.attributes (siempre vacía, redundante)
        Schema::table('variants', function (Blueprint $table): void {
            $table->dropColumn('attributes');
        });

        // 2. Añadir columna products.group_key (columna dedicada, índice único)
        Schema::table('products', function (Blueprint $table): void {
            $table->string('group_key', 200)->nullable()->after('sku');
        });

        // El índice GIN sobre group_key no aplica — usamos btree para VARCHAR
        DB::statement('CREATE UNIQUE INDEX uq_products_group_key ON products(group_key) WHERE group_key IS NOT NULL');
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('group_key');
        });

        Schema::table('variants', function (Blueprint $table): void {
            $table->jsonb('attributes')->nullable();
        });
    }
};
