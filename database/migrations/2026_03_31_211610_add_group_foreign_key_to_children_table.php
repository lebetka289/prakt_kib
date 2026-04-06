<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function childrenGroupForeignKeyExists(): bool
    {
        $database = Schema::getConnection()->getDatabaseName();

        $row = DB::selectOne(
            'select CONSTRAINT_NAME from information_schema.TABLE_CONSTRAINTS
             where TABLE_SCHEMA = ? and TABLE_NAME = ? and CONSTRAINT_TYPE = ? and CONSTRAINT_NAME = ?',
            [$database, 'children', 'FOREIGN KEY', 'children_group_id_foreign']
        );

        return $row !== null;
    }

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('children') || ! Schema::hasTable('groups')) {
            return;
        }

        if ($this->childrenGroupForeignKeyExists()) {
            return;
        }

        Schema::table('children', function (Blueprint $table) {
            $table->foreign('group_id')->references('id')->on('groups')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('children')) {
            return;
        }

        if (! $this->childrenGroupForeignKeyExists()) {
            return;
        }

        Schema::table('children', function (Blueprint $table) {
            $table->dropForeign(['group_id']);
        });
    }
};
