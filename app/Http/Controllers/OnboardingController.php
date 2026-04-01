<?php

namespace App\Http\Controllers;

use App\Models\UserProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class OnboardingController extends Controller
{
    /**
     * Basic info onboarding endpoint
     */
    public function basicInfo(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string',
            'last_name' => 'nullable|string',
            'bio' => 'nullable|string',
            'country' => 'nullable|string',
            'city' => 'nullable|string',
        ]);

        $user = $request->user();
        $profile = $user->profile;

        if (!$profile) {
            $profile = $user->profile()->create([
                'avatar_config' => UserProfile::generateAvatarConfig(),
                'onboarding_steps' => [],
            ]);
        }

        // Update user name with first_name
        $user->update([
            'name' => $validated['first_name'],
        ]);

        // Update profile with other data
        $profile->update([
            'bio' => $validated['bio'] ?? '',
            'country' => $validated['country'] ?? '',
            'city' => $validated['city'] ?? '',
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'profile' => [
                    'name' => $validated['first_name'],
                    'bio' => $validated['bio'] ?? '',
                    'country' => $validated['country'] ?? '',
                    'city' => $validated['city'] ?? '',
                ]
            ]
        ]);
    }

    /**
     * Get user's onboarding status and current step (API for /api/onboarding/status)
     */
    public function getStatus(Request $request)
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }
            
            $profile = $user->profile;

            // Create profile if it doesn't exist
            if (!$profile) {
                $profile = $user->profile()->create([
                    'avatar_config' => UserProfile::generateAvatarConfig(),
                    'onboarding_steps' => [],
                ]);
            }

            // Safely get progress
            $progress = 0;
            try {
                if (method_exists($profile, 'getOnboardingProgress')) {
                    $progress = $profile->getOnboardingProgress();
                } else {
                    // Fallback calculation
                    $completedSteps = is_array($profile->onboarding_steps) ? $profile->onboarding_steps : [];
                    $totalSteps = 4; // basic_info, education, preferences, avatar
                    $progress = empty($completedSteps) ? 0 : round((count($completedSteps) / $totalSteps) * 100);
                }
            } catch (\Exception $e) {
                Log::warning('Failed to get onboarding progress: ' . $e->getMessage());
                $progress = 0;
            }

            // Safely get current step
            $currentStep = ['key' => 'basic_info', 'label' => 'Basic Information'];
            try {
                $currentStep = $this->getCurrentStep($profile);
            } catch (\Exception $e) {
                Log::warning('Failed to get current step: ' . $e->getMessage());
            }

            // Check if onboarding is complete
            if ($user->completed_onboarding || $profile->onboarding_completed) {
                $currentStep = ['key' => 'consent_resume', 'label' => 'Consent & Resume'];
                $progress = 100;
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'profile' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                    ],
                    'status' => [
                        'current_step' => $currentStep,
                        'progress' => $progress,
                        'has_completed_onboarding' => (bool)$user->completed_onboarding,
                    ]
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Onboarding status error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch onboarding status',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Step 1: Basic Information
     */
    public function updateBasicInfo(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'phone' => 'nullable|string|max:20',
                'date_of_birth' => 'nullable|date|before:today',
                'gender' => 'nullable|in:male,female,other,prefer_not_to_say',
                'bio' => 'nullable|string|max:500',
                'country' => 'nullable|string|max:100',
                'city' => 'nullable|string|max:100',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation errors',
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = $request->user();
            $profile = $user->profile;

            if (!$profile) {
                $profile = $user->profile()->create([
                    'avatar_config' => UserProfile::generateAvatarConfig(),
                    'onboarding_steps' => [],
                ]);
            }

            $profile->update($validator->validated());
            $profile->completeStep('basic_info');

            return response()->json([
                'success' => true,
                'message' => 'Basic information updated successfully!',
                'data' => [
                    'profile' => $profile->fresh()
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Update basic info error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update basic information',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Step 2: Education & Experience
     */
    public function updateEducation(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'education_level' => 'required|in:high_school,bachelor_degree,master_degree,phd,diploma,certificate,other',
                'field_of_study' => 'nullable|string|max:100',
                'current_position' => 'nullable|string|max:100',
                'years_of_experience' => 'nullable|integer|min:0|max:50',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation errors',
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = $request->user();
            $profile = $user->profile;

            if (!$profile) {
                return response()->json([
                    'success' => false,
                    'message' => 'Profile not found'
                ], 404);
            }

            $profile->update($validator->validated());
            $profile->completeStep('education');

            return response()->json([
                'success' => true,
                'message' => 'Education information updated successfully!',
                'data' => [
                    'profile' => $profile->fresh()
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Update education error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update education information',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Step 3: Career Preferences
     */
    public function updatePreferences(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'preferred_industries' => 'nullable|array',
                'preferred_industries.*' => 'string|max:50',
                'job_types' => 'nullable|array',
                'job_types.*' => 'in:full-time,part-time,contract,freelance,internship',
                'experience_level' => 'nullable|in:entry,mid,senior,executive',
                'skills' => 'nullable|array',
                'skills.*' => 'string|max:50',
                'interests' => 'nullable|array',
                'interests.*' => 'string|max:50',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation errors',
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = $request->user();
            $profile = $user->profile;

            if (!$profile) {
                return response()->json([
                    'success' => false,
                    'message' => 'Profile not found'
                ], 404);
            }

            $profile->update($validator->validated());
            $profile->completeStep('preferences');

            return response()->json([
                'success' => true,
                'message' => 'Career preferences updated successfully!',
                'data' => [
                    'profile' => $profile->fresh()
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Update preferences error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update career preferences',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Step 4: Avatar Selection
     */
    public function updateAvatar(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'avatar_type' => 'required|in:uploaded,generated,default',
                'avatar_file' => 'required_if:avatar_type,uploaded|image|mimes:jpeg,png,jpg,gif|max:2048',
                'avatar_config' => 'required_if:avatar_type,generated|array',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation errors',
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = $request->user();
            $profile = $user->profile;

            if (!$profile) {
                return response()->json([
                    'success' => false,
                    'message' => 'Profile not found'
                ], 404);
            }

            if ($request->avatar_type === 'uploaded' && $request->hasFile('avatar_file')) {
                // Handle file upload
                $file = $request->file('avatar_file');
                $filename = 'avatars/' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
                
                // Store image
                $path = $file->storeAs('public', $filename);
                $avatarUrl = Storage::url($filename);
                
                $profile->update([
                    'avatar_type' => 'uploaded',
                    'avatar_url' => $avatarUrl,
                    'avatar_config' => null,
                ]);
            } elseif ($request->avatar_type === 'generated') {
                // Use provided config or generate new one
                $config = $request->avatar_config ?? UserProfile::generateAvatarConfig();
                
                $profile->update([
                    'avatar_type' => 'generated',
                    'avatar_config' => $config,
                    'avatar_url' => null,
                ]);
            } else {
                // Default avatar
                $profile->update([
                    'avatar_type' => 'default',
                    'avatar_url' => null,
                    'avatar_config' => null,
                ]);
            }

            $profile->completeStep('avatar');

            return response()->json([
                'success' => true,
                'message' => 'Avatar updated successfully!',
                'data' => [
                    'profile' => $profile->fresh()
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Update avatar error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update avatar',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Complete onboarding process
     */
    public function completeOnboarding(Request $request)
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $profile = $user->profile;

            if (!$profile) {
                $profile = $user->profile()->create([
                    'avatar_config' => UserProfile::generateAvatarConfig(),
                ]);
            }

            // Mark onboarding as completed in both user and profile
            $user->update([
                'completed_onboarding' => true,
            ]);

            $profile->update([
                'onboarding_completed' => true,
                'onboarding_completed_at' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Onboarding completed successfully! Welcome to SimDive!',
                'data' => [
                    'user' => [
                        'completed_onboarding' => true,
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Onboarding completion error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to complete onboarding',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Get available options for dropdowns
     */
    public function getOptions()
    {
        return response()->json([
            'success' => true,
            'options' => [
                'education_levels' => [
                    'high_school' => 'High School',
                    'bachelor_degree' => 'Bachelor\'s Degree',
                    'master_degree' => 'Master\'s Degree',
                    'phd' => 'PhD',
                    'diploma' => 'Diploma',
                    'certificate' => 'Certificate',
                    'other' => 'Other',
                ],
                'experience_levels' => [
                    'entry' => 'Entry Level (0-2 years)',
                    'mid' => 'Mid Level (3-5 years)',
                    'senior' => 'Senior Level (6+ years)',
                    'executive' => 'Executive Level',
                ],
                'job_types' => [
                    'full-time' => 'Full-time',
                    'part-time' => 'Part-time',
                    'contract' => 'Contract',
                    'freelance' => 'Freelance',
                    'internship' => 'Internship',
                ],
                'industries' => [
                    'technology' => 'Technology',
                    'finance' => 'Finance',
                    'healthcare' => 'Healthcare',
                    'education' => 'Education',
                    'retail' => 'Retail',
                    'manufacturing' => 'Manufacturing',
                    'consulting' => 'Consulting',
                    'media' => 'Media & Entertainment',
                    'nonprofit' => 'Non-profit',
                    'government' => 'Government',
                    'other' => 'Other',
                ],
                'common_skills' => [
                    'JavaScript', 'Python', 'Java', 'C++', 'React', 'Node.js',
                    'Leadership', 'Project Management', 'Communication',
                    'Problem Solving', 'Team Work', 'Data Analysis',
                    'Marketing', 'Sales', 'Customer Service', 'Design',
                ],
            ],
        ]);
    }

    /**
     * Determine the current step based on completed steps
     */
    private function getCurrentStep($profile)
    {
        $steps = [
            'basic_info' => 'Basic Information',
            'education' => 'Education & Experience',
            'preferences' => 'Career Preferences',
            'avatar' => 'Avatar Selection',
        ];

        $completedSteps = is_array($profile->onboarding_steps) ? $profile->onboarding_steps : [];

        foreach ($steps as $key => $label) {
            if (!in_array($key, $completedSteps)) {
                return ['key' => $key, 'label' => $label];
            }
        }

        // If all steps are complete, return consent_resume step
        return ['key' => 'consent_resume', 'label' => 'Consent & Resume'];
    }
}