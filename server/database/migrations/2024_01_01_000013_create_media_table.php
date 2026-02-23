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
        Schema::create('media', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('type', 20);
            $table->string('file_name', 255);
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('url', 1024);
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->timestampTz('created_at')->useCurrent();
        });

        DB::statement("ALTER TABLE media ADD CONSTRAINT chk_media_type CHECK (type IN ('image','video','document'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
