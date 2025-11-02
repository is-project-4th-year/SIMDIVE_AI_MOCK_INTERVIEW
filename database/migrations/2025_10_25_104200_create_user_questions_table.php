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
        Schema::create('user_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('question_id')->unique(); // Unique identifier for the question
            $table->string('title');
            $table->text('description');
            $table->string('difficulty')->default('medium');
            $table->string('category')->default('algorithms');
            $table->json('skills')->nullable(); // Store as JSON array
            $table->json('starter_code')->nullable(); // Store starter code for different languages
            $table->json('examples')->nullable(); // Store examples
            $table->json('constraints')->nullable(); // Store constraints
            $table->json('test_cases')->nullable(); // Store test cases for execution
            $table->json('solutions')->nullable(); // Store reference solutions
            $table->timestamps();

            $table->index(['user_id', 'question_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_questions');
    }
};
