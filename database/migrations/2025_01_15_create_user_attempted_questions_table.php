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
        Schema::create('user_attempted_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('question_id'); // External question ID from ML service
            $table->string('question_title');
            $table->string('category')->nullable();
            $table->string('difficulty')->nullable();
            $table->text('question_description')->nullable();
            $table->longText('user_code')->nullable();
            $table->string('language')->nullable();
            $table->json('execution_result')->nullable(); // Stores stdout, stderr, success status
            $table->integer('time_spent_seconds')->default(0);
            $table->integer('attempts')->default(1);
            $table->boolean('solved')->default(false);
            $table->integer('score')->default(0); // 0-100
            $table->json('test_results')->nullable();
            $table->timestamps();

            // Indexes for fast lookups
            $table->index(['user_id', 'question_id']);
            $table->index(['user_id', 'solved']);
            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_attempted_questions');
    }
};
