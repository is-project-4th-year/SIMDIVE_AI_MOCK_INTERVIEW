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
            // CodeBERT semantic similarity score (0-100)
            $table->decimal('similarity_score', 5, 2)->nullable()->after('score');
            
            // Code maintainability index (0-100)
            $table->decimal('maintainability_index', 5, 2)->nullable()->after('similarity_score');
            
            // Feedback category from AI analysis
            $table->string('feedback_category')->nullable()->after('maintainability_index');
            
            // Detailed AI feedback text
            $table->text('ai_feedback')->nullable()->after('feedback_category');
            
            // Code quality metrics (JSON)
            $table->json('code_quality_metrics')->nullable()->after('ai_feedback');
            
            // Overall evaluation score combining all metrics
            $table->decimal('overall_evaluation_score', 5, 2)->nullable()->after('code_quality_metrics');
            
            // Skill-based performance tracking
            $table->json('skill_performance')->nullable()->after('overall_evaluation_score');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('interview_sessions', function (Blueprint $table) {
            $table->dropColumn([
                'similarity_score',
                'maintainability_index',
                'feedback_category',
                'ai_feedback',
                'code_quality_metrics',
                'overall_evaluation_score',
                'skill_performance'
            ]);
        });
    }
};
