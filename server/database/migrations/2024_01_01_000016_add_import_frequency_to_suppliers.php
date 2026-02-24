<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', function (Blueprint $table): void {
            // Expresión cron estándar (ej: "0 * * * *" = cada hora, "*/30 * * * *" = cada 30 min)
            // NULL = no agendar automáticamente
            $table->string('import_frequency', 100)->nullable()->default(null)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table): void {
            $table->dropColumn('import_frequency');
        });
    }
};
