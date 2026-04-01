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
        Schema::table('interview_sessions', function (Blueprint $table) {
            // Add answers column to store per-question answers
            $table->json('answers')->nullable()->after('user_code');
            
            // Add questions column to store the interview questions
            $table->json('questions')->nullable()->after('problem_statement');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('interview_sessions', function (Blueprint $table) {
            $table->dropColumn(['answers', 'questions']);
        });
    }
};
