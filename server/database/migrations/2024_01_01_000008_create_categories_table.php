<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ltree type requires raw DDL — Blueprint has no ltree support
        DB::statement("
            CREATE TABLE categories (
                id         BIGSERIAL PRIMARY KEY,
                parent_id  BIGINT REFERENCES categories(id) ON DELETE SET NULL,
                code       VARCHAR(100) NOT NULL,
                path       LTREE,
                depth      SMALLINT     NOT NULL DEFAULT 0,
                sort_order SMALLINT     NOT NULL DEFAULT 0,
                is_active  BOOLEAN      NOT NULL DEFAULT TRUE,
                created_at TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
                updated_at TIMESTAMPTZ  NOT NULL DEFAULT NOW(),
                CONSTRAINT uq_categories_code UNIQUE (code)
            )
        ");

        DB::statement('CREATE INDEX idx_categories_path ON categories USING GIST (path)');
        DB::statement('CREATE INDEX idx_categories_parent_id ON categories(parent_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
