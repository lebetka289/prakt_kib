<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->foreignId('group_id')->nullable()->after('recipient_id')->constrained()->nullOnDelete();
        });

        Schema::create('school_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('monthly_price_rub')->default(5900);
            $table->unsignedTinyInteger('lessons_per_month')->default(8);
            $table->timestamps();
        });

        Schema::create('child_month_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('child_id')->constrained()->cascadeOnDelete();
            $table->string('year_month', 7);
            $table->unsignedInteger('amount_rub');
            $table->string('status')->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['child_id', 'year_month']);
        });

        Schema::create('location_manager', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->foreignId('manager_profile_id')->constrained('manager_profiles')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['location_id', 'manager_profile_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_manager');
        Schema::dropIfExists('child_month_payments');
        Schema::dropIfExists('school_settings');

        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('group_id');
        });
    }
};
