<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Mail\VerificationCodeMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;


class AuthController extends Controller
{
    public function getProfile(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated.'
            ], 401);
        }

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
                // Structure matches ProfileController::show for ProfilePage.jsx
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role ?? 'Not specified',
                'bio' => $profile->bio ?? '',
                'country' => $profile->country ?? '',
                'city' => $profile->city ?? '',
                'timezone' => $profile->timezone ?? '',
                'profile_completeness' => $profile->profile_completeness ?? 0,
                'is_email_verified' => $user->email_verified_at !== null,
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
     * Update user profile with onboarding data (PUT /api/users/{id})
     */
    public function updateOnboarding(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $profile = $user->profile;

        if (!$profile) {
            $profile = $user->profile()->create([
                'avatar_config' => ['style' => 'default'],
            ]);
        }

        // Update user name if provided
        if ($request->has('first_name')) {
            $user->name = $request->input('first_name');
        }

        // Update profile fields
        $profile->phone = $request->input('phone', $profile->phone);
        $profile->date_of_birth = $request->input('dateOfBirth', $profile->date_of_birth);
        $profile->gender = $request->input('gender', $profile->gender);
        $profile->bio = $request->input('bio', $profile->bio);
        $profile->country = $request->input('country', $profile->country);
        $profile->city = $request->input('city', $profile->city);
        $profile->education_level = $request->input('educationLevel', $profile->education_level);
        $profile->field_of_study = $request->input('fieldOfStudy', $profile->field_of_study);
        $profile->current_position = $request->input('currentPosition', $profile->current_position);
        $profile->years_of_experience = $request->input('yearsOfExperience', $profile->years_of_experience);
        $profile->preferred_industries = $request->input('preferredIndustries', $profile->preferred_industries);
        $profile->job_types = $request->input('jobTypes', $profile->job_types);
        $profile->skills = $request->input('skills', $profile->skills);
        $profile->interests = $request->input('interests', $profile->interests);
        $profile->avatar_url = $request->input('avatar', $profile->avatar_url);
        $profile->avatar_config = $request->input('avatarConfig', $profile->avatar_config);
        $profile->onboarding_completed = $request->input('onboarding_completed', $profile->onboarding_completed);

        // Mark onboarding as completed on user model
        if ($request->input('onboarding_completed')) {
            $user->completed_onboarding = true;
        }

        $user->save();
        $profile->save();

        return response()->json([
            'user' => $user,
            'profile' => $profile
        ]);
    }
    /**
     * Test endpoint to verify controller is working
     */
    public function test()
    {
        return response()->json(['message' => 'AuthController is working!']);
    }

    /**
     * Register a new user
     * All users can register, but must set up 2FA after registration
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Create user
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => User::ROLE_USER, // Default to user role
            ]);

            // Generate verification code
            $verificationCode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            $user->update([
                'email_verification_token' => $verificationCode,
                'two_factor_expires_at' => Carbon::now()->addMinutes(30),
            ]);

            // Send verification email
            $this->sendVerificationEmail($user, $verificationCode);

            return response()->json([
                'success' => true,
                'message' => 'Registration successful! Please check your email for verification code and set up 2FA.',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
                'requires_verification' => true,
                'requires_2fa_setup' => true
            ]);

        } catch (\Exception $e) {
            Log::error('Registration failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Registration failed. Please try again.'
            ], 500);
        }
    }
        // Return user data for /api/user
    public function getUserData(Request $request)
    {
        $user = $request->user();
        return response()->json([
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $user->avatar,
            'is_first_visit' => $user->first_dashboard_visit,
            'has_completed_onboarding' => $user->completed_onboarding,
            'is_admin' => $user->is_admin,
            'completed_onboarding' => $user->completed_onboarding,
        ]);
    }

    // Mark onboarding as completed
    public function completeOnboarding(Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not authenticated.'
            ], 401);
        }
        try {
            $user->completed_onboarding = true;
            $user->save();
            return response()->json([
                'success' => true,
                'message' => 'Onboarding completed successfully.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to complete onboarding.'
            ], 500);
        }
    }

    // Track first dashboard visit
    public function trackDashboardVisit(Request $request)
    {
        $user = $request->user();
        if ($user->first_dashboard_visit) {
            $user->first_dashboard_visit = false;
            $user->save();
        }
        return response()->json(['success' => true]);
    }

    /**
     * Verify user email with verification code
     */
    public function verifyEmail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'code' => 'required|string|size:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        // Log the incoming request for debugging
        \Log::debug('Verification attempt', [
            'email' => $request->email,
            'code' => $request->code
        ]);

        $user = User::where('email', $request->email)
                   ->where('email_verification_token', $request->code)
                   ->where('two_factor_expires_at', '>', Carbon::now())
                   ->first();

        if (!$user) {
            \Log::debug('Verification failed: user not found or code expired', [
                'email' => $request->email, 
                'code' => $request->code,
                'current_time' => \Carbon\Carbon::now()
            ]);

            // Let's also check what's in the database
            $userCheck = User::where('email', $request->email)->first();
            if ($userCheck) {
                \Log::debug('User exists but verification failed', [
                    'stored_code' => $userCheck->email_verification_token,
                    'expiry' => $userCheck->two_factor_expires_at,
                    'already_verified' => $userCheck->email_verified_at
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired verification code.'
            ], 400);
        }

        // Log before update
        \Log::debug('User found, attempting verification', [
            'user_id' => $user->id,
            'email' => $user->email,
            'current_verified_at' => $user->email_verified_at
        ]);

        // Use direct database update instead of model update
        $affectedRows = \DB::table('users')
            ->where('id', $user->id)
            ->update([
                'email_verified_at' => \Carbon\Carbon::now(),
                'email_verification_token' => null,
                'two_factor_expires_at' => null,
                'updated_at' => \Carbon\Carbon::now()
            ]);

        // Refresh the user model to get updated data
        $user->refresh();

        \Log::debug('Verification update result', [
            'email' => $user->email,
            'affected_rows' => $affectedRows,
            'email_verified_at' => $user->email_verified_at,
            'verification_token' => $user->email_verification_token
        ]);

        if ($affectedRows === 0) {
            \Log::error('Database update failed - no rows affected');
            return response()->json([
                'success' => false,
                'message' => 'Verification update failed. Please try again.'
            ], 500);
        }

        // Create token automatically after verification
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Email verified successfully! You are now logged in.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at,
            ],
            'token' => $token
        ]);
    }

    /**
     * Login user
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials.'
            ], 401);
        }

        if (!$user->email_verified_at) {
            return response()->json([
                'success' => false,
                'message' => 'Please verify your email first.',
                'requires_verification' => true
            ], 401);
        }

        // Check if user has 2FA enabled (required for all users)
        if (!$user->two_factor_secret) {
            return response()->json([
                'success' => false,
                'message' => 'Please set up two-factor authentication before logging in.',
                'requires_2fa_setup' => true
            ], 401);
        }

        // Revoke existing tokens (optional - for single session)
        // $user->tokens()->delete();

        // Create new token
        $token = $user->createToken('auth_token')->plainTextToken;

        // Determine onboarding and login state
        $requiresOnboarding = !$user->completed_onboarding;
        $isFirstLogin = $user->created_at->eq($user->updated_at);

        // Update last login time
        $user->updateLastLogin();

        return response()->json([
            'success' => true,
            'message' => 'Login successful!',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at,
                'is_admin' => $user->is_admin,
                'completed_onboarding' => $user->completed_onboarding,
                'has_completed_onboarding' => $user->completed_onboarding,
            ],
            'token' => $token,
            'requires_onboarding' => $requiresOnboarding,
            'is_first_login' => $isFirstLogin,
        ]);
    }

    /**
     * Logout user
     */
    public function logout(Request $request)
    {
        try {
            $request->user()->currentAccessToken()->delete();

            return response()->json([
                'success' => true,
                'message' => 'Logged out successfully.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Logout failed.'
            ], 500);
        }
    }

    /**
     * Resend verification code
     */
    public function resendVerification(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found.'
            ], 404);
        }

        if ($user->email_verified_at) {
            return response()->json([
                'success' => false,
                'message' => 'Email is already verified.'
            ], 400);
        }

        try {
            // Generate new verification code
            $verificationCode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            $user->update([
                'email_verification_token' => $verificationCode,
                'two_factor_expires_at' => Carbon::now()->addMinutes(30),
            ]);

            // Send verification email
            $this->sendVerificationEmail($user, $verificationCode);

            return response()->json([
                'success' => true,
                'message' => 'Verification code sent successfully!'
            ]);

        } catch (\Exception $e) {
            Log::error('Resend verification failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to send verification code. Please try again.'
            ], 500);
        }
    }

    /**
     * Get user profile (protected route)
     */
    public function user(Request $request)
    {
        $user = $request->user();
        return response()->json([
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $user->avatar,
            'is_first_visit' => $user->first_dashboard_visit,
            'has_completed_onboarding' => $user->completed_onboarding
        ]);
    }

    /**
     * Update user profile (protected route)
     */
    public function updateProfile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'current_password' => 'required_with:password|string',
            'password' => 'sometimes|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();

        // If password is being updated, verify current password
        if ($request->has('password')) {
            if (!Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Current password is incorrect.'
                ], 400);
            }
            $user->password = Hash::make($request->password);
        }

        // Update name if provided
        if ($request->has('name')) {
            $user->name = $request->name;
        }

        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully!',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at,
            ]
        ]);
    }

    /**
     * Send verification email
     */
    private function sendVerificationEmail($user, $code)
    {
        try {
            Mail::to($user->email)->send(new VerificationCodeMail($code));
            Log::info("Verification email sent successfully to {$user->email}");
        } catch (\Exception $e) {
            Log::error("Failed to send verification email to {$user->email}: " . $e->getMessage());
            throw new \Exception('Failed to send verification email: ' . $e->getMessage());
        }
    }
}