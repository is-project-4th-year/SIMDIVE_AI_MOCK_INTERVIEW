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
        Schema::create('interview_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('title')->default('Untitled Interview');
            $table->enum('type', ['technical', 'behavioral', 'system_design', 'coding'])->default('coding');
            $table->enum('difficulty', ['easy', 'medium', 'hard'])->default('medium');
            $table->string('programming_language')->nullable();
            $table->enum('status', ['draft', 'active', 'paused', 'completed', 'abandoned'])->default('draft');
            
            // Session timing
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->integer('duration_minutes')->nullable(); // Actual duration
            $table->integer('time_limit_minutes')->default(60); // Planned duration
            
            // Content and progress
            $table->longText('problem_statement')->nullable();
            $table->longText('user_code')->nullable();
            $table->longText('ai_generated_solution')->nullable();
            $table->json('test_cases')->nullable();
            $table->json('user_test_results')->nullable();
            
            // Scoring and feedback
            $table->integer('score')->nullable(); // 0-100
            $table->json('feedback')->nullable(); // AI feedback
            $table->json('performance_metrics')->nullable(); // Time complexity, space complexity, etc.
            
            // Session metadata
            $table->json('session_config')->nullable(); // Interview settings
            $table->text('notes')->nullable(); // User notes
            $table->boolean('is_practice')->default(true);
            
            $table->timestamps();
            
            // Indexes for better performance
            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'created_at']);
            $table->index('type');
            $table->index('difficulty');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('interview_sessions');
    }
};