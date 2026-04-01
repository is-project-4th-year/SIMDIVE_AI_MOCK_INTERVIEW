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
        Schema::create('session_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('interview_session_id')->nullable()->constrained('interview_sessions')->onDelete('cascade');
            $table->string('event_type'); // e.g., 'session_start', 'session_pause', 'question_answered', 'onboarding_step_completed'
            $table->json('data')->nullable(); // Additional event data (e.g., question_id, answer, score)
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('session_events');
    }
};
