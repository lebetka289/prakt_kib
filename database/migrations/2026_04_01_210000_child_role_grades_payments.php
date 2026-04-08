<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('children', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('parent_profile_id')->constrained()->nullOnDelete();
        });

        Schema::table('child_month_payments', function (Blueprint $table) {
            $table->unsignedSmallInteger('lessons_purchased')->nullable()->after('amount_rub');
        });

        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_profile_id')->constrained('teacher_profiles')->cascadeOnDelete();
            $table->foreignId('lesson_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('value');
            $table->string('comment')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grades');

        Schema::table('child_month_payments', function (Blueprint $table) {
            $table->dropColumn('lessons_purchased');
        });

        Schema::table('children', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
