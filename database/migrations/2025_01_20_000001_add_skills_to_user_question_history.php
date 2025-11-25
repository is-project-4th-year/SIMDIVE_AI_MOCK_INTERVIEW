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
        Schema::table('user_question_history', function (Blueprint $table) {
            // Add skills tracking
            $table->json('skills_assessed')->nullable()->after('time_spent')->comment('Array of skills tested in this question');
            $table->json('skill_scores')->nullable()->after('skills_assessed')->comment('Score breakdown per skill');
            $table->string('category')->nullable()->after('skill_scores')->comment('Question category/topic');
            $table->string('confidence_level')->nullable()->after('category')->comment('User confidence: beginner, intermediate, advanced, mastered');
            $table->text('feedback')->nullable()->after('confidence_level')->comment('AI-generated feedback on this question');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_question_history', function (Blueprint $table) {
            $table->dropColumn(['skills_assessed', 'skill_scores', 'category', 'confidence_level', 'feedback']);
        });
    }
};
