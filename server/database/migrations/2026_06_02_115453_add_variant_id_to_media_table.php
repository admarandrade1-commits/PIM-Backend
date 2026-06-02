<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table): void {
            $table->unsignedBigInteger('variant_id')
                ->nullable()
                ->after('id')
                ->comment('Variante à qual esta imagem pertence (null = imagem do produto geral)');

            $table->foreign('variant_id')
                ->references('id')
                ->on('variants')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table): void {
            $table->dropForeign(['variant_id']);
            $table->dropColumn('variant_id');
        });
    }
};
