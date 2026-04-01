<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\Api\AnalyticsController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public routes (no authentication required)
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/verify-email', [AuthController::class, 'verifyEmail']);
    Route::post('/resend-verification', [AuthController::class, 'resendVerification']);
    Route::get('/test', [AuthController::class, 'test']);
});

// Direct login route for compatibility
Route::post('/login', [AuthController::class, 'login']);

// Direct routes without auth prefix (for backward compatibility)
Route::post('/verify-email', [AuthController::class, 'verifyEmail']);
Route::post('/resend-verification', [AuthController::class, 'resendVerification']);

// Public code execution routes (no authentication required)
Route::prefix('code')->group(function () {
    Route::post('/execute', [\App\Http\Controllers\CodeExecutionController::class, 'execute']);
    Route::post('/execute-piston', [\App\Http\Controllers\CodeExecutionController::class, 'executePiston']);
    Route::get('/languages', [\App\Http\Controllers\CodeExecutionController::class, 'languages']);
    Route::get('/piston-runtimes', [\App\Http\Controllers\CodeExecutionController::class, 'getPistonRuntimes']);
});

// Test routes
Route::get('/test-simple', function () {
    return response()->json(['message' => 'API is working']);
});

Route::middleware('auth:sanctum')->get('/test-auth', function (Request $request) {
    return response()->json([
        'message' => 'Authentication works!',
        'user_id' => $request->user()->id,
        'user_name' => $request->user()->name,
    ]);
});

// Protected routes (require authentication)
Route::middleware('auth:sanctum')->group(function () {
    // Auth routes
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']); // CHANGED FROM getUserData to user
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::post('/complete-onboarding', [AuthController::class, 'completeOnboarding']);
        Route::post('/track-dashboard-visit', [AuthController::class, 'trackDashboardVisit']);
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
        Route::get('/', [\App\Http\Controllers\ProfileController::class, 'show']);
        Route::put('/update', [\App\Http\Controllers\ProfileController::class, 'updateProfile']);
        Route::post('/upload-resume', [\App\Http\Controllers\ProfileController::class, 'uploadResume']);
    });

    // Dashboard route
    Route::get('/dashboard', function (Request $request) {
        $user = $request->user();
        $profile = $user->profile;
        
        // Check if onboarding is completed
        if (!$profile) {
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

    // Interview Session routes
    Route::prefix('sessions')->group(function () {
        Route::get('/', [\App\Http\Controllers\InterviewSessionController::class, 'index']);
        Route::post('/', [\App\Http\Controllers\InterviewSessionController::class, 'store']);
        Route::get('/{session}', [\App\Http\Controllers\InterviewSessionController::class, 'show']);
        Route::put('/{session}', [\App\Http\Controllers\InterviewSessionController::class, 'update']);
        Route::delete('/{session}', [\App\Http\Controllers\InterviewSessionController::class, 'destroy']);
        
        // Session actions
        Route::post('/{session}/start', [\App\Http\Controllers\InterviewSessionController::class, 'start']);
        Route::post('/{session}/complete', [\App\Http\Controllers\InterviewSessionController::class, 'complete']);
        Route::post('/{session}/pause', [\App\Http\Controllers\InterviewSessionController::class, 'pause']);
        Route::post('/{session}/resume', [\App\Http\Controllers\InterviewSessionController::class, 'resume']);
        Route::post('/{session}/abandon', [\App\Http\Controllers\InterviewSessionController::class, 'abandon']);
        Route::put('/{session}/code', [\App\Http\Controllers\InterviewSessionController::class, 'updateCode']);
        
        // Question answers
        Route::post('/{session}/answers', [\App\Http\Controllers\InterviewSessionController::class, 'saveAnswer']);
        Route::get('/{session}/answers', [\App\Http\Controllers\InterviewSessionController::class, 'getAnswers']);
        
        // Code evaluation with CodeBERT
        Route::post('/{session}/evaluate-code', [\App\Http\Controllers\InterviewSessionController::class, 'evaluateCode']);

        // Analytics
        Route::get('/analytics', [\App\Http\Controllers\InterviewSessionController::class, 'analytics']);
    });
    
    // User analytics and leaderboard
    Route::get('/user/analytics', [\App\Http\Controllers\InterviewSessionController::class, 'userAnalytics']);
    Route::get('/leaderboard', [\App\Http\Controllers\InterviewSessionController::class, 'leaderboard']);

    // User management routes
    Route::put('/users/{id}', [AuthController::class, 'updateOnboarding']);
    Route::get('/users/{id}', [AuthController::class, 'getProfile']);

    // Analytics routes for session events
    Route::post('/session-events', [AnalyticsController::class, 'storeSessionEvent']);

    // Question routes
    Route::prefix('questions')->group(function () {
        Route::post('/generate', [\App\Http\Controllers\QuestionController::class, 'generateQuestions']);
        Route::get('/', [\App\Http\Controllers\QuestionController::class, 'getUserQuestions']);
        Route::get('/{questionId}', [\App\Http\Controllers\QuestionController::class, 'getQuestion']);
        
        // Smart question caching system
        Route::post('/smart', [\App\Http\Controllers\SmartQuestionController::class, 'getQuestions']);
        Route::post('/mark-seen', [\App\Http\Controllers\SmartQuestionController::class, 'markAsSeen']);
        Route::post('/update-completion', [\App\Http\Controllers\SmartQuestionController::class, 'updateCompletion']);
    });

    // User Attempted Questions routes (track all questions user has tackled)
    Route::prefix('user-attempted-questions')->group(function () {
        Route::post('/', [\App\Http\Controllers\UserAttemptedQuestionController::class, 'store']);
        Route::get('/', [\App\Http\Controllers\UserAttemptedQuestionController::class, 'index']);
        Route::get('/stats', [\App\Http\Controllers\UserAttemptedQuestionController::class, 'stats']);
        Route::get('/attempted-ids', [\App\Http\Controllers\UserAttemptedQuestionController::class, 'attemptedIds']);
        Route::get('/{attempt}', [\App\Http\Controllers\UserAttemptedQuestionController::class, 'show']);
        Route::delete('/{attempt}', [\App\Http\Controllers\UserAttemptedQuestionController::class, 'destroy']);
    });

    // Skill Progress routes
    Route::prefix('skills')->group(function () {
        Route::get('/progress', [\App\Http\Controllers\SkillProgressController::class, 'getUserSkillProgress']);
        Route::get('/session/{sessionId}/breakdown', [\App\Http\Controllers\SkillProgressController::class, 'getSessionSkillBreakdown']);
        Route::get('/recommendations', [\App\Http\Controllers\SkillProgressController::class, 'getSkillRecommendations']);
    });
});

// Admin API routes
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard-data', [App\Http\Controllers\Api\AdminController::class, 'dashboardData']);
    Route::get('/users', [App\Http\Controllers\Api\AdminController::class, 'users']);
    Route::get('/sessions', [App\Http\Controllers\Api\AdminController::class, 'sessions']);
    Route::get('/analytics', [App\Http\Controllers\Api\AdminController::class, 'analytics']);
    Route::get('/realtime-data', [App\Http\Controllers\Api\AdminController::class, 'realtimeData']);

    // Analytics routes
    Route::prefix('analytics')->group(function () {
        Route::get('/', [AnalyticsController::class, 'index']);
        Route::get('/user-activity', [AnalyticsController::class, 'userActivity']);
    });
});