<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('school_media')) {
            Schema::create('school_media', function (Blueprint $table) {
                $table->id();
                $table->string('title')->nullable();
                $table->string('provider')->default('kiber-one');
                $table->string('kind')->default('photo');
                $table->string('source_url', 2048)->unique();
                $table->string('local_path')->nullable();
                $table->json('meta')->nullable();
                $table->timestamps();
            });
            return;
        }

        if (! Schema::hasColumn('school_media', 'meta')) {
            Schema::table('school_media', function (Blueprint $table) {
                $table->json('meta')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('school_media');
    }
};
