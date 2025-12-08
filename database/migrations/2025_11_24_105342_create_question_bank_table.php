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
        Schema::create('question_bank', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->string('category', 50);
            $table->string('difficulty', 20);
            $table->json('examples')->nullable();
            $table->json('test_cases');
            $table->json('constraints')->nullable();
            $table->json('hints')->nullable();
            $table->text('function_signature')->nullable();
            $table->string('time_complexity', 50)->nullable();
            $table->string('space_complexity', 50)->nullable();
            $table->json('tags')->nullable(); // For skills matching
            $table->string('source', 50)->default('llm'); // 'llm', 'manual', 'imported'
            $table->integer('usage_count')->default(0);
            $table->float('avg_success_rate')->nullable();
            $table->integer('avg_completion_time')->nullable();
            $table->timestamps();
            
            // Indexes for fast retrieval
            $table->index('category');
            $table->index('difficulty');
            $table->index(['category', 'difficulty']);
        });

        // Track which questions users have seen
        Schema::create('user_question_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('question_id')->references('id')->on('question_bank')->onDelete('cascade');
            $table->foreignId('session_id')->nullable()->constrained('interview_sessions')->onDelete('set null');
            $table->boolean('completed')->default(false);
            $table->integer('score')->nullable();
            $table->integer('time_spent')->nullable(); // seconds
            $table->timestamps();
            
            // Prevent duplicate entries
            $table->unique(['user_id', 'question_id']);
            $table->index('user_id');
            $table->index('session_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_question_history');
        Schema::dropIfExists('question_bank');
    }
};
