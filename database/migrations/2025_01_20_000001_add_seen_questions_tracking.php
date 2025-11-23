<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Track which questions each user has seen
        Schema::create('user_seen_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('question_id'); // From ML service
            $table->timestamp('seen_at');
            $table->boolean('completed')->default(false);
            $table->integer('score')->nullable();
            
            $table->index(['user_id', 'question_id']);
            $table->index('seen_at');
        });
    }

    public function down()
    {
        Schema::dropIfExists('user_seen_questions');
    }
};
