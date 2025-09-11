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
                'timezone' => $profile->timezone ?? '',
                'profile_completeness' => $profile->profile_completeness ?? 0,
                'is_email_verified' => $user->email_verified_at ? true : false,
                'has_completed_onboarding' => $user->completed_onboarding ?? false,
                'avatar_config' => $profile->avatar_config ?? null,
                'phone' => $profile->phone ?? null,
                'date_of_birth' => $profile->date_of_birth ?? null,
                'gender' => $profile->gender ?? null,
                'education_level' => $profile->education_level ?? null,
                'field_of_study' => $profile->field_of_study ?? null,
                'current_job_title' => $profile->current_position ?? null,
                'years_of_experience' => $profile->years_of_experience ?? null,
                'work_experience' => $profile->work_experience ?? null,
                'skills' => $profile->skills ?? null,
                'interests' => $profile->interests ?? null,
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
            $data['skills'] = array_map('trim', explode(',', $data['skills']));
        }
        if (isset($data['interests']) && is_string($data['interests'])) {
            $data['interests'] = array_map('trim', explode(',', $data['interests']));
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

        // Update profile fields
        $profileFields = [
            'bio', 'country', 'city', 'timezone', 'phone', 'date_of_birth',
            'gender', 'education_level', 'field_of_study', 'current_position',
            'years_of_experience', 'work_experience', 'skills', 'interests',
            'learning_goals', 'learning_style', 'study_time_preference',
            'job_description', 'resume_file'
        ];

        $profileData = [];
        foreach ($profileFields as $field) {
            if (isset($data[$field])) {
                $profileData[$field] = $data[$field];
            }
        }

        if (!empty($profileData)) {
            $profile->update($profileData);
        }

        // Update user name if provided (map first_name to name)
        if (isset($data['first_name'])) {
            $user->name = $data['first_name'];
            $user->save();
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
                'timezone' => $profile->timezone ?? '',
                'profile_completeness' => $profile->profile_completeness ?? 0,
                'is_email_verified' => $user->email_verified_at ? true : false,
                'has_completed_onboarding' => $user->completed_onboarding ?? false,
                'avatar_config' => $profile->avatar_config ?? null,
                'phone' => $profile->phone ?? null,
                'date_of_birth' => $profile->date_of_birth ?? null,
                'gender' => $profile->gender ?? null,
                'education_level' => $profile->education_level ?? null,
                'field_of_study' => $profile->field_of_study ?? null,
                'current_job_title' => $profile->current_position ?? null,
                'years_of_experience' => $profile->years_of_experience ?? null,
                'work_experience' => $profile->work_experience ?? null,
                'skills' => $profile->skills ?? null,
                'interests' => $profile->interests ?? null,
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
}