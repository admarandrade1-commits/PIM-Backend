<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('DROP INDEX IF EXISTS idx_variants_barcode');
        DB::statement('CREATE UNIQUE INDEX uq_variants_barcode ON variants(barcode) WHERE barcode IS NOT NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS uq_variants_barcode');
        DB::statement('CREATE INDEX idx_variants_barcode ON variants(barcode)');
    }
};
