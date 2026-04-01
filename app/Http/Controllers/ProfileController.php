<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile data for API endpoint.
     */
    public function show(Request $request)
    {
        $user = $request->user();
        $profile = $user->profile;

        if (!$profile) {
            // Create a default profile if not exists
            $profile = $user->profile()->create([
                'avatar_config' => ['style' => 'default'],
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role ?? 'Not specified',
                'bio' => $profile->bio ?? '',
                'country' => $profile->country ?? '',
                'city' => $profile->city ?? '',
                'profile_completeness' => $profile->profile_completeness ?? 0,
                'is_email_verified' => $user->email_verified_at ? true : false,
                'has_completed_onboarding' => $user->completed_onboarding ?? false,
                'avatar_config' => $profile->avatar_config ?? null,
                'phone' => $profile->phone ?? null,
                'date_of_birth' => $profile->date_of_birth ?? null,
                'gender' => $profile->gender ?? null,
                'education_level' => $profile->education_level ?? null,
                'field_of_study' => $profile->field_of_study ?? null,
                'current_position' => $profile->current_position ?? null,
                'years_of_experience' => $profile->years_of_experience ?? null,
                'work_experience' => $profile->work_experience ?? null,
                'skills' => $profile->skills ?? null,
                'interests' => $profile->interests ?? null,
                'preferred_industries' => $profile->preferred_industries ?? null,
                'job_types' => $profile->job_types ?? null,
                'experience_level' => $profile->experience_level ?? null,
                'profile_public' => $profile->profile_public ?? false,
                'show_email' => $profile->show_email ?? false,
                'show_phone' => $profile->show_phone ?? false,
                'learning_goals' => $profile->learning_goals ?? null,
                'learning_style' => $profile->learning_style ?? null,
                'study_time_preference' => $profile->study_time_preference ?? null,
                'job_description' => $profile->job_description ?? '',
                'resume_file' => $profile->resume_file ?? '',
                'days_since_joined' => $profile->days_since_joined ?? 0,
                'courses_completed' => $profile->courses_completed ?? 0,
                'certificates_earned' => $profile->certificates_earned ?? 0,
                'total_study_hours' => $profile->total_study_hours ?? 0,
                'created_at' => $profile->created_at ?? $user->created_at,
                'updated_at' => $profile->updated_at ?? $user->updated_at,
            ]
        ]);
    }
    /**
     * Upload resume file and update user profile.
     */
    public function uploadResume(Request $request)
    {
        $user = $request->user();
        $profile = $user->profile;
        if (!$profile) {
            $profile = $user->profile()->create([
                'avatar_config' => ['style' => 'default'],
            ]);
        }

        if (!$request->hasFile('resume')) {
            return response()->json(['success' => false, 'message' => 'No file uploaded.'], 400);
        }

        $file = $request->file('resume');
        $allowed = ['pdf', 'doc', 'docx'];
        $ext = strtolower($file->getClientOriginalExtension());
        if (!in_array($ext, $allowed)) {
            return response()->json(['success' => false, 'message' => 'Invalid file type.'], 400);
        }
        if ($file->getSize() > 5 * 1024 * 1024) {
            return response()->json(['success' => false, 'message' => 'File too large.'], 400);
        }

        $filename = 'resume_' . $user->id . '_' . time() . '.' . $ext;
        $path = $file->move(public_path('uploads'), $filename);
        $publicPath = '/uploads/' . $filename;

        $profile->resume_file = $publicPath;
        $profile->save();

        return response()->json(['success' => true, 'resume_file' => $publicPath]);
    }
    /**
     * Update the user's profile information via API.
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $profile = $user->profile;

        if (!$profile) {
            $profile = $user->profile()->create([
                'avatar_config' => ['style' => 'default'],
            ]);
        }

        // Get all the data from the request
        $data = $request->all();

        // Map current_job_title to current_position for backend compatibility
        if (isset($data['current_job_title'])) {
            $data['current_position'] = $data['current_job_title'];
        }

        // Convert skills/interests to arrays if they are comma-separated strings
        if (isset($data['skills']) && is_string($data['skills'])) {
            $data['skills'] = array_values(array_filter(array_map('trim', explode(',', $data['skills']))));
        }
        if (isset($data['interests']) && is_string($data['interests'])) {
            $data['interests'] = array_values(array_filter(array_map('trim', explode(',', $data['interests']))));
        }
        // Convert preferred_industries/job_types to arrays if they are comma-separated strings
        if (isset($data['preferred_industries']) && is_string($data['preferred_industries'])) {
            $data['preferred_industries'] = array_values(array_filter(array_map('trim', explode(',', $data['preferred_industries']))));
        }
        if (isset($data['job_types']) && is_string($data['job_types'])) {
            $data['job_types'] = array_values(array_filter(array_map('trim', explode(',', $data['job_types']))));
        }

        // Convert years_of_experience to integer if it's a string or range
        if (isset($data['years_of_experience'])) {
            if (is_string($data['years_of_experience'])) {
                // If it's a range like "0-1", take the lower bound
                if (preg_match('/^(\d+)[^\d]*/', $data['years_of_experience'], $matches)) {
                    $data['years_of_experience'] = (int)$matches[1];
                } else {
                    // Fallback: try to cast directly
                    $data['years_of_experience'] = (int)$data['years_of_experience'];
                }
            }
        }
        // Normalize boolean toggles
        foreach (['profile_public', 'show_email', 'show_phone'] as $boolField) {
            if (array_key_exists($boolField, $data)) {
                $val = $data[$boolField];
                if (is_string($val)) {
                    $lower = strtolower($val);
                    if (in_array($lower, ['1','true','yes','on'])) {
                        $data[$boolField] = true;
                    } elseif (in_array($lower, ['0','false','no','off',''])) {
                        $data[$boolField] = false;
                    }
                } else {
                    $data[$boolField] = (bool)$val;
                }
            }
        }

        // Update profile fields
        $profileFields = [
            'bio', 'country', 'city', 'phone', 'date_of_birth',
            'gender', 'education_level', 'field_of_study', 'current_position',
            'years_of_experience', 'work_experience', 'skills', 'interests',
            'preferred_industries', 'job_types', 'experience_level',
            'learning_goals', 'learning_style', 'study_time_preference',
            'job_description', 'resume_file', 'profile_public', 'show_email', 'show_phone'
        ];

        $profileData = [];
        foreach ($profileFields as $field) {
            if (isset($data[$field])) {
                $profileData[$field] = $data[$field];
            }
        }

        // Track if resume or job_description changed (for skill extraction)
        $shouldExtractSkills = false;
        if (!empty($profileData)) {
            // Convert empty strings to null to allow deletion/clearing
            foreach ($profileData as $k => $v) {
                if ($v === '') {
                    $profileData[$k] = null;
                }
            }
            
            // Check if resume or job_description was updated
            if ((isset($profileData['resume_file']) && $profileData['resume_file'] !== $profile->resume_file) ||
                (isset($profileData['job_description']) && $profileData['job_description'] !== $profile->job_description)) {
                $shouldExtractSkills = true;
            }
            
            $profile->update($profileData);
        }

        // Update user name if provided (map first_name to name)
        if (isset($data['first_name'])) {
            $user->name = $data['first_name'];
            $user->save();
        }
        
        // Trigger skill extraction if resume or job description changed
        if ($shouldExtractSkills) {
            try {
                $this->triggerSkillExtraction($user, $profile);
            } catch (\Exception $e) {
                \Log::warning("Skill extraction failed for user {$user->id}: {$e->getMessage()}");
                // Don't fail the profile update if skill extraction fails
            }
        }

        // Return updated profile data
        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully!',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role ?? 'Not specified',
                'bio' => $profile->bio ?? '',
                'country' => $profile->country ?? '',
                'city' => $profile->city ?? '',
                'profile_completeness' => $profile->profile_completeness ?? 0,
                'is_email_verified' => $user->email_verified_at ? true : false,
                'has_completed_onboarding' => $user->completed_onboarding ?? false,
                'avatar_config' => $profile->avatar_config ?? null,
                'phone' => $profile->phone ?? null,
                'date_of_birth' => $profile->date_of_birth ?? null,
                'gender' => $profile->gender ?? null,
                'education_level' => $profile->education_level ?? null,
                'field_of_study' => $profile->field_of_study ?? null,
                'current_position' => $profile->current_position ?? null,
                'years_of_experience' => $profile->years_of_experience ?? null,
                'work_experience' => $profile->work_experience ?? null,
                'skills' => $profile->skills ?? null,
                'interests' => $profile->interests ?? null,
                'preferred_industries' => $profile->preferred_industries ?? null,
                'job_types' => $profile->job_types ?? null,
                'experience_level' => $profile->experience_level ?? null,
                'profile_public' => $profile->profile_public ?? false,
                'show_email' => $profile->show_email ?? false,
                'show_phone' => $profile->show_phone ?? false,
                'learning_goals' => $profile->learning_goals ?? null,
                'learning_style' => $profile->learning_style ?? null,
                'study_time_preference' => $profile->study_time_preference ?? null,
                'days_since_joined' => $profile->days_since_joined ?? 0,
                'courses_completed' => $profile->courses_completed ?? 0,
                'certificates_earned' => $profile->certificates_earned ?? 0,
                'total_study_hours' => $profile->total_study_hours ?? 0,
                'created_at' => $profile->created_at ?? $user->created_at,
                'updated_at' => $profile->updated_at ?? $user->updated_at,
            ]
        ]);
    }
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /**
     * Trigger skill extraction when profile is updated
     */
    private function triggerSkillExtraction($user, $profile)
    {
        // Get resume text and job description
        $resumeText = $profile->resume_file ? $this->extractTextFromResume($profile->resume_file) : '';
        $jobDescription = $profile->job_description ?? '';

        if (!$resumeText && !$jobDescription) {
            return; // Nothing to extract
        }

        // Call ML service to extract skills
        $mlService = app('App\Services\MLService');
        
        try {
            // Extract skills from resume
            if ($resumeText) {
                $resumeSkills = $mlService->extractSkills($resumeText);
            }

            // Extract skills from job description
            if ($jobDescription) {
                $jobSkills = $mlService->extractSkills($jobDescription);
            }

            // Merge and deduplicate skills
            $allSkills = array_unique(array_merge($resumeSkills ?? [], $jobSkills ?? []));

            // Update user profile with extracted skills
            $profile->update([
                'skills' => array_values($allSkills),
                'skills_extracted_at' => now(),
            ]);

            $user->update([
                'skills_extracted_at' => now(),
            ]);

            \Log::info("Skills extracted for user {$user->id}: " . count($allSkills) . " skills found");
        } catch (\Exception $e) {
            \Log::error("Failed to extract skills for user {$user->id}: {$e->getMessage()}");
            throw $e;
        }
    }

    /**
     * Extract text from resume file
     */
    private function extractTextFromResume($resumePath)
    {
        // For now, return empty string (would need PDF/DOC parsing library)
        // In production, use a library like smalot/pdfparser or phpoffice/phpword
        return '';
    }
}
