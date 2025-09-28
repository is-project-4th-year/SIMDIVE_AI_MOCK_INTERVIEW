<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'phone',
        'date_of_birth',
        'gender',
        'bio',
        'education_level',
        'field_of_study',
        'current_position',
        'years_of_experience',
        'preferred_industries',
        'job_types',
        'experience_level',
        'avatar_url',
        'avatar_type',
        'avatar_config',
        'onboarding_completed',
        'onboarding_steps',
        'onboarding_completed_at',
        'skills',
        'interests',
        'country',
        'city',
        'timezone',
        'profile_public',
        'show_email',
        'show_phone',
        'work_experience',
        'learning_goals',
        'learning_style',
        'study_time_preference',
        'job_description',
        'resume_file',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'preferred_industries' => 'array',
        'job_types' => 'array',
        'onboarding_steps' => 'array',
        'skills' => 'array',
        'interests' => 'array',
        'avatar_config' => 'array',
        'onboarding_completed' => 'boolean',
        'profile_public' => 'boolean',
        'show_email' => 'boolean',
        'show_phone' => 'boolean',
        'onboarding_completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if user has completed a specific onboarding step
     */
    public function hasCompletedStep(string $step): bool
    {
        $steps = $this->onboarding_steps ?? [];
        return in_array($step, $steps);
    }

    /**
     * Mark an onboarding step as completed
     */
    public function completeStep(string $step): void
    {
        $steps = $this->onboarding_steps ?? [];
        if (!in_array($step, $steps)) {
            $steps[] = $step;
            $this->onboarding_steps = $steps;
            $this->save();
        }
    }

    /**
     * Get onboarding progress percentage
     */
    public function getOnboardingProgress(): int
    {
        $totalSteps = ['basic_info', 'education', 'experience', 'preferences', 'avatar'];
        $completedSteps = $this->onboarding_steps ?? [];
        
        if (empty($totalSteps)) return 100;
        
        return (int) ((count($completedSteps) / count($totalSteps)) * 100);
    }

    /**
     * Check if onboarding is fully completed
     */
    public function isOnboardingCompleted(): bool
    {
        return $this->onboarding_completed && $this->getOnboardingProgress() >= 100;
    }

    /**
     * Generate a random avatar configuration
     */
    public static function generateAvatarConfig(): array
    {
        $styles = ['adventurer', 'avataaars', 'big-ears', 'big-smile', 'croodles', 'fun-emoji'];
        $backgrounds = ['#ff6b6b', '#4ecdc4', '#45b7d1', '#96ceb4', '#feca57', '#ff9ff3'];
        
        return [
            'style' => $styles[array_rand($styles)],
            'seed' => uniqid(),
            'backgroundColor' => $backgrounds[array_rand($backgrounds)],
        ];
    }
}
