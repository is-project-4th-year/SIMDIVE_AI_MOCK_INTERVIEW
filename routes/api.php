<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\OnboardingController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


// Direct routes without auth prefix (for backward compatibility)
Route::post('/verify-email', [AuthController::class, 'verifyEmail']);
Route::post('/resend-verification', [AuthController::class, 'resendVerification']);

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/verify-email', [AuthController::class, 'verifyEmail']);
    Route::post('/resend-verification', [AuthController::class, 'resendVerification']);
    Route::get('/test', [AuthController::class, 'test']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'getUserData']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::post('/complete-onboarding', [AuthController::class, 'completeOnboarding']);
        Route::post('/track-dashboard-visit', [AuthController::class, 'trackDashboardVisit']);
    });
});

// Protected routes (require authentication)
Route::middleware('auth:sanctum')->group(function () {
    // Auth routes
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
    });

    // Onboarding routes
    Route::prefix('onboarding')->group(function () {
        Route::get('/status', [OnboardingController::class, 'getStatus']);
        Route::get('/options', [OnboardingController::class, 'getOptions']);
        Route::post('/basic-info', [OnboardingController::class, 'updateBasicInfo']);
        Route::post('/education', [OnboardingController::class, 'updateEducation']);
        Route::post('/preferences', [OnboardingController::class, 'updatePreferences']);
        Route::post('/avatar', [OnboardingController::class, 'updateAvatar']);
        Route::post('/complete', [OnboardingController::class, 'completeOnboarding']);
    });

    // User profile routes
    Route::prefix('profile')->group(function () {
        Route::get('/', [AuthController::class, 'getProfile']);
        Route::put('/update', [AuthController::class, 'updateProfile']);
    });

    // Main app routes (after onboarding)

    Route::get('/dashboard', function (Request $request) {
        $user = $request->user();
        $profile = $user->profile;
        // Check if onboarding is completed
        if (!$profile || !$profile->isOnboardingCompleted()) {
            return response()->json([
                'success' => false,
                'message' => 'Please complete your profile setup first.',
                'requires_onboarding' => true,
            ], 200);
        }
        return response()->json([
            'success' => true,
            'message' => 'Welcome to your dashboard!',
            'user' => $user,
            'profile' => $profile,
        ]);
    });

    Route::put('/users/{id}', [App\Http\Controllers\AuthController::class, 'updateOnboarding']);
        Route::get('/users/{id}', [App\Http\Controllers\AuthController::class, 'show']);
});
