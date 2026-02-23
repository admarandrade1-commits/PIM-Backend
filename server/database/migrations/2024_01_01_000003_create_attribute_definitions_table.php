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
        Schema::create('attribute_definitions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('code', 50)->unique('uq_attribute_definitions_code');
            $table->jsonb('name');
            $table->string('type', 20);
            $table->jsonb('options')->nullable();
            $table->boolean('is_variant')->default(false);
            $table->boolean('is_filterable')->default(false);
            $table->smallInteger('sort_order')->default(0);
        });

        DB::statement("ALTER TABLE attribute_definitions ADD CONSTRAINT chk_attr_type CHECK (type IN ('select','text','number','boolean'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('attribute_definitions');
    }
};
