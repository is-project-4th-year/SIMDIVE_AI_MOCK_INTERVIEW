<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            // Basic Info
            $table->string('phone')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->enum('gender', ['male', 'female', 'other', 'prefer_not_to_say'])->nullable();
            $table->text('bio')->nullable();
            // Education & Professional
            $table->enum('education_level', [
                'high_school',
                'bachelor_degree', 
                'master_degree',
                'phd',
                'diploma',
                'certificate',
                'other'
            ])->nullable();
            $table->string('field_of_study')->nullable();
            $table->string('current_position')->nullable();
            $table->integer('years_of_experience')->default(0);
            // Interview Preferences
            $table->json('preferred_industries')->nullable();
            $table->json('job_types')->nullable();
            $table->enum('experience_level', ['entry', 'mid', 'senior', 'executive'])->nullable();
            // Avatar & Personalization
            $table->string('avatar_url')->nullable();
            $table->string('avatar_type')->default('generated');
            $table->json('avatar_config')->nullable();
            // Onboarding Status
            $table->boolean('onboarding_completed')->default(false);
            $table->json('onboarding_steps')->nullable();
            $table->timestamp('onboarding_completed_at')->nullable();
            // Skills & Interests
            $table->json('skills')->nullable();
            $table->json('interests')->nullable();
            // Location
            $table->string('country')->nullable();
            $table->string('city')->nullable();
            $table->string('timezone')->nullable();
            // Privacy Settings
            $table->boolean('profile_public')->default(false);
            $table->boolean('show_email')->default(false);
            $table->boolean('show_phone')->default(false);
            $table->timestamps();
            // Indexes
            $table->index('education_level');
            $table->index('experience_level');
            $table->index('onboarding_completed');
        });
    }

    public function down()
    {
        Schema::dropIfExists('user_profiles');
    }
};
