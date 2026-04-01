<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('daily_user_activity_rollups', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->unsignedBigInteger('total_users')->default(0);
            $table->unsignedBigInteger('active_users')->default(0); // Users with at least one session event
            $table->unsignedBigInteger('new_users')->default(0);
            $table->unsignedBigInteger('total_sessions')->default(0);
            $table->unsignedBigInteger('completed_onboarding_users')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_user_activity_rollups');
    }
};
