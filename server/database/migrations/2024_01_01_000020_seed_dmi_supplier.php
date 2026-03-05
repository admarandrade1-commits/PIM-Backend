<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Sync the sequence in case data was seeded manually without advancing it
        DB::statement("SELECT setval('suppliers_id_seq', (SELECT MAX(id) FROM suppliers))");

        DB::table('suppliers')->insertOrIgnore([
            'code'       => 'dmi',
            'name'       => 'DMI',
            'api_type'   => 'rest_json',
            'api_config' => json_encode(['username' => '', 'password' => '']),
            'is_active'  => true,
        ]);
    }

    public function down(): void
    {
        DB::table('suppliers')->where('code', 'dmi')->delete();
    }
};
