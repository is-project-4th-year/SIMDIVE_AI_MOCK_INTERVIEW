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
    /**
     * Update user profile with onboarding data (PUT /api/users/{id})
     */
    public function updateOnboarding(Request $request, $id)
    {
        $user = User::findOrFail($id);

        // Accept all onboarding fields
        $user->name = $request->input('first_name', $user->name);
        $user->phone = $request->input('phone', $user->phone);
        $user->date_of_birth = $request->input('dateOfBirth', $user->date_of_birth);
        $user->gender = $request->input('gender', $user->gender);
        $user->bio = $request->input('bio', $user->bio);
        $user->country = $request->input('country', $user->country);
        $user->city = $request->input('city', $user->city);
        $user->education_level = $request->input('educationLevel', $user->education_level);
        $user->field_of_study = $request->input('fieldOfStudy', $user->field_of_study);
        $user->current_position = $request->input('currentPosition', $user->current_position);
        $user->years_of_experience = $request->input('yearsOfExperience', $user->years_of_experience);
        $user->preferred_industries = $request->input('preferredIndustries', $user->preferred_industries);
        $user->job_types = $request->input('jobTypes', $user->job_types);
        $user->skills = $request->input('skills', $user->skills);
        $user->interests = $request->input('interests', $user->interests);
        $user->avatar = $request->input('avatar', $user->avatar);
        $user->avatar_config = $request->input('avatarConfig', $user->avatar_config);
        $user->onboarding_completed = $request->input('onboarding_completed', $user->onboarding_completed);

        $user->save();

        return response()->json($user);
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
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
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
            // Generate 6-digit verification code
            $verificationCode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'email_verification_token' => $verificationCode,
                'two_factor_expires_at' => Carbon::now()->addMinutes(30),
            ]);

            // Send verification email
            $this->sendVerificationEmail($user, $verificationCode);

            return response()->json([
                'success' => true,
                'message' => 'Registration successful! Please check your email for verification code.',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ]
            ], 201);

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
            'has_completed_onboarding' => $user->completed_onboarding
        ]);
    }

    // Mark onboarding as completed
    public function completeOnboarding(Request $request)
    {
        $user = $request->user();
        $user->completed_onboarding = true;
        $user->save();
        return response()->json(['success' => true]);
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

        // Update first visit flag
        $credentials = $request->only('email', 'password');
        if (Auth::attempt($credentials)) {
            $user = Auth::user();
            $token = $user->createToken('auth-token')->plainTextToken;
            return response()->json([
                'user' => $user,
                'token' => $token,
                'requires_onboarding' => !$user->completed_onboarding,
                'is_first_login' => !$user->completed_onboarding
            ]);
        }

        // Revoke existing tokens (optional - for single session)
        // $user->tokens()->delete();

        // Create new token
        $token = $user->createToken('auth_token')->plainTextToken;

        // New onboarding and login state fields
        $requiresOnboarding = !$user->completed_onboarding;
        $isFirstLogin = $user->created_at->eq($user->updated_at); // or use a dedicated last_login_at field if available

        return response()->json([
            'success' => true,
            'message' => 'Login successful!',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at,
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