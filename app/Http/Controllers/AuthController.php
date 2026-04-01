<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserProfile;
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
     * Get authenticated user data (for /api/auth/user)
     * CRITICAL: Always refresh from database to get latest data
     */
    public function user(Request $request)
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }
            
            // CRITICAL: Refresh user from database to get latest completed_onboarding status
            $user->refresh();
            
            // Load profile relationship
            $user->load('profile');
            
            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified_at' => $user->email_verified_at,
                    'is_admin' => $user->is_admin ?? false,
                    'completed_onboarding' => (bool)$user->completed_onboarding,
                    'has_completed_onboarding' => (bool)$user->completed_onboarding,
                    'profile' => $user->profile,
                ]
            ]);
            
        } catch (\Exception $e) {
            Log::error('Auth user endpoint error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch user data',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Mark onboarding as completed
     * CRITICAL: Properly save and verify the completed_onboarding flag
     */
    public function completeOnboarding(Request $request)
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated.'
                ], 401);
            }
            
            // Mark onboarding as completed
            $user->completed_onboarding = true;
            $saved = $user->save();
            
            // Verify it was saved
            $user->refresh();
            
            Log::info('Onboarding completed', [
                'user_id' => $user->id,
                'saved' => $saved,
                'completed_onboarding' => $user->completed_onboarding
            ]);
            
            if (!$user->completed_onboarding) {
                Log::error('Failed to save completed_onboarding flag', [
                    'user_id' => $user->id
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to save onboarding status.'
                ], 500);
            }
            
            // Refresh user to ensure we have latest data
            $user->refresh();
            
            // Return full user data to update frontend cache
            return response()->json([
                'success' => true,
                'message' => 'Onboarding completed successfully.',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified_at' => $user->email_verified_at,
                    'is_admin' => $user->is_admin ?? false,
                    'role' => $user->role ?? 'user',
                    'completed_onboarding' => (bool)$user->completed_onboarding,
                    'has_completed_onboarding' => (bool)$user->completed_onboarding,
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Complete onboarding error: ' . $e->getMessage());
            Log::error('Stack trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to complete onboarding.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Get user profile data
     */
    public function getProfile(Request $request)
    {
        try {
            $user = $request->user();
            
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated.'
                ], 401);
            }

            $user->refresh();
            $profile = $user->profile;
            
            if (!$profile) {
                $profile = $user->profile()->create([
                    'avatar_config' => UserProfile::generateAvatarConfig(),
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
                    'is_email_verified' => $user->email_verified_at !== null,
                    'has_completed_onboarding' => (bool)$user->completed_onboarding,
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
        } catch (\Exception $e) {
            Log::error('Get profile error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch profile',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Register a new user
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
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => User::ROLE_USER,
            ]);

            $verificationCode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            $user->update([
                'email_verification_token' => $verificationCode,
            ]);

            $this->sendVerificationEmail($user, $verificationCode);

            return response()->json([
                'success' => true,
                'message' => 'Registration successful! Please check your email for verification code.',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                ],
                'requires_verification' => true,
            ]);

        } catch (\Exception $e) {
            Log::error('Registration failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Registration failed. Please try again.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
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

        $user = User::where('email', $request->email)
                   ->where('email_verification_token', $request->code)
                   ->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired verification code.'
            ], 400);
        }

        $affectedRows = \DB::table('users')
            ->where('id', $user->id)
            ->update([
                'email_verified_at' => Carbon::now(),
                'email_verification_token' => null,
                'updated_at' => Carbon::now()
            ]);

        $user->refresh();

        if ($affectedRows === 0) {
            Log::error('Database update failed - no rows affected');
            return response()->json([
                'success' => false,
                'message' => 'Verification update failed. Please try again.'
            ], 500);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Email verified successfully! You are now logged in.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at,
                'completed_onboarding' => (bool)$user->completed_onboarding,
                'has_completed_onboarding' => (bool)$user->completed_onboarding,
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

        $token = $user->createToken('auth_token')->plainTextToken;
        $requiresOnboarding = !$user->completed_onboarding;

        if (method_exists($user, 'updateLastLogin')) {
            $user->updateLastLogin();
        }

        return response()->json([
            'success' => true,
            'message' => 'Login successful!',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at,
                'is_admin' => $user->is_admin ?? false,
                'completed_onboarding' => (bool)$user->completed_onboarding,
                'has_completed_onboarding' => (bool)$user->completed_onboarding,
            ],
            'token' => $token,
            'requires_onboarding' => $requiresOnboarding,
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
            Log::error('Logout error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Logout failed.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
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
            $verificationCode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            $user->update([
                'email_verification_token' => $verificationCode,
            ]);

            $this->sendVerificationEmail($user, $verificationCode);

            return response()->json([
                'success' => true,
                'message' => 'Verification code sent successfully!'
            ]);

        } catch (\Exception $e) {
            Log::error('Resend verification failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to send verification code. Please try again.',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Track first dashboard visit
     */
    public function trackDashboardVisit(Request $request)
    {
        try {
            $user = $request->user();
            
            if ($user && isset($user->first_dashboard_visit) && $user->first_dashboard_visit) {
                $user->first_dashboard_visit = false;
                $user->save();
            }
            
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error('Track dashboard visit error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to track dashboard visit'
            ], 500);
        }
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