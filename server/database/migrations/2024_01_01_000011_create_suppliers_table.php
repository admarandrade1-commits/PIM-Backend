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
        Schema::create('suppliers', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('code', 50)->unique('uq_suppliers_code');
            $table->string('name', 255);
            $table->string('api_type', 20)->nullable();
            $table->jsonb('api_config')->default('{}');
            $table->integer('rate_limit_rpm')->nullable();
            $table->decimal('reliability', 3, 2)->default(1.00);
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE suppliers ADD CONSTRAINT chk_suppliers_api_type CHECK (api_type IN ('rest_json','rest_xml','csv','scraping'))");
        DB::statement('ALTER TABLE suppliers ADD CONSTRAINT chk_suppliers_reliability CHECK (reliability >= 0.00 AND reliability <= 1.00)');
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};
