<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    /**
     * Get general analytics data.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        // Example: Get total users
        $totalUsers = DB::table('users')->count();

        // Example: Get total interview sessions
        $totalSessions = DB::table('interview_sessions')->count();

        // Example: Get onboarding completion rate
        $completedOnboardingUsers = DB::table('users')->where('onboarding_completed', true)->count();
        $onboardingCompletionRate = $totalUsers > 0 ? ($completedOnboardingUsers / $totalUsers) * 100 : 0;

        return response()->json([
            'total_users' => $totalUsers,
            'total_sessions' => $totalSessions,
            'onboarding_completion_rate' => round($onboardingCompletionRate, 2),
            // Add more analytics data as needed
        ]);
    }

    /**
     * Get user activity timeline.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function userActivity(Request $request)
    {
        // This will eventually pull from a session_events table
        // For now, return dummy data or basic user login/session creation data
        $recentLogins = DB::table('users')
            ->select('name', 'email', 'last_login_at')
            ->whereNotNull('last_login_at')
            ->orderByDesc('last_login_at')
            ->limit(10)
            ->get();

        return response()->json([
            'recent_logins' => $recentLogins,
            'message' => 'User activity data will be enhanced with session_events.',
        ]);
    }
}
