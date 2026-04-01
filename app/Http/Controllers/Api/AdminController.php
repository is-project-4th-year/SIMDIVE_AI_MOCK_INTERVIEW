<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\InterviewSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
        $this->middleware('admin');
    }

    /**
     * Get dashboard data
     */
    public function dashboardData()
    {
        try {
            \Log::info('AdminController: dashboardData called');

            $stats = $this->getDashboardStats();
            $recentSessions = $this->getRecentSessions();
            $userGrowthData = $this->getUserGrowthData();
            $sessionAnalytics = $this->getSessionAnalytics();
            $topPerformers = $this->getTopPerformers();

            return response()->json([
                'stats' => $stats,
                'recentSessions' => $recentSessions,
                'userGrowthData' => $userGrowthData,
                'sessionAnalytics' => $sessionAnalytics,
                'topPerformers' => $topPerformers,
            ]);
        } catch (\Exception $e) {
            \Log::error('AdminController: dashboardData error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Failed to fetch dashboard data'], 500);
        }
    }

    /**
     * Get users with pagination and filters
     */
    public function users(Request $request)
    {
        try {
            // Use simple queries like AuthController to avoid PostgreSQL driver issues
            $users = User::select('id', 'name', 'email', 'is_admin', 'email_verified_at', 'created_at', 'last_login_at')
                ->orderBy('created_at', 'desc')
                ->get();

            // Apply search filter in PHP (like AuthController does simple operations)
            if ($request->has('search') && $request->search) {
                $search = strtolower($request->search);
                $users = $users->filter(function($user) use ($search) {
                    return strpos(strtolower($user->name), $search) !== false ||
                           strpos(strtolower($user->email), $search) !== false;
                });
            }

            // Apply admin filter
            if ($request->has('filter') && $request->filter !== 'all') {
                if ($request->filter === 'admin') {
                    $users = $users->where('is_admin', true);
                } elseif ($request->filter === 'user') {
                    $users = $users->where('is_admin', false);
                }
            }

            // Get real profile data for each user (using simple queries like AuthController)
            $usersArray = $users->map(function($user) {
                // Get real profile data with simple query (like AuthController does)
                $profile = \DB::table('user_profiles')->where('user_id', $user->id)->first();
                
                // Get real interview sessions count with simple query
                $sessionsCount = \DB::table('interview_sessions')->where('user_id', $user->id)->count();
                
                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'is_admin' => $user->is_admin,
                    'email_verified_at' => $user->email_verified_at,
                    'created_at' => $user->created_at,
                    'last_login_at' => $user->last_login_at,
                    'interview_sessions_count' => $sessionsCount,
                    'profile' => $profile ? [
                        'job_title' => $profile->current_position ?? 'Not specified',
                        'experience_level' => $profile->experience_level ?? 'Not specified',
                        'education_level' => $profile->education_level ?? 'Not specified',
                        'field_of_study' => $profile->field_of_study ?? 'Not specified',
                        'country' => $profile->country ?? 'Not specified',
                        'city' => $profile->city ?? 'Not specified',
                        'bio' => $profile->bio ?? '',
                        'skills' => $profile->skills ?? [],
                        'interests' => $profile->interests ?? [],
                    ] : [
                        'job_title' => 'Profile not completed',
                        'experience_level' => 'Not specified',
                        'education_level' => 'Not specified',
                        'field_of_study' => 'Not specified',
                        'country' => 'Not specified',
                        'city' => 'Not specified',
                        'bio' => '',
                        'skills' => [],
                        'interests' => [],
                    ]
                ];
            })->values();

            // Simple pagination
            $perPage = 15;
            $currentPage = $request->get('page', 1);
            $total = $usersArray->count();
            $offset = ($currentPage - 1) * $perPage;
            $paginatedUsers = $usersArray->slice($offset, $perPage)->values();

            return response()->json([
                'data' => $paginatedUsers,
                'current_page' => $currentPage,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => ceil($total / $perPage),
                'from' => $offset + 1,
                'to' => min($offset + $perPage, $total),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch users',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get sessions with pagination and filters
     */
    public function sessions(Request $request)
    {
        try {
            $query = InterviewSession::with(['user'])
                ->latest();

            // Filter by status
            if ($request->has('status') && $request->status !== 'all') {
                $query->where('status', $request->status);
            }

            // Filter by date range
            if ($request->has('date_from') && $request->date_from) {
                $query->whereDate('created_at', '>=', $request->date_from);
            }
            if ($request->has('date_to') && $request->date_to) {
                $query->whereDate('created_at', '<=', $request->date_to);
            }

            // Search by user or session title
            if ($request->has('search') && $request->search) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhereHas('user', function($userQuery) use ($search) {
                          $userQuery->where('name', 'like', "%{$search}%")
                                   ->orWhere('email', 'like', "%{$search}%");
                      });
                });
            }

            $sessions = $query->paginate(20);

            return response()->json($sessions);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch sessions',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get analytics data
     */
    public function analytics()
    {
        try {
            $analytics = [
                'userStats' => $this->getUserAnalytics(),
                'sessionStats' => $this->getSessionAnalytics(),
                'performanceMetrics' => $this->getPerformanceMetrics(),
                'realtimeData' => $this->getRealtimeData(),
            ];

            return response()->json($analytics);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch analytics',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get real-time data
     */
    public function realtimeData()
    {
        try {
            return response()->json([
                'activeUsers' => $this->getActiveUsersCount(),
                'activeSessions' => $this->getActiveSessionsCount(),
                'todayStats' => $this->getTodayStats(),
                'recentActivity' => $this->getRecentActivity(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to fetch realtime data',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    private function getDashboardStats()
    {
        $totalUsers = User::count();
        $totalSessions = InterviewSession::count();
        $activeSessions = InterviewSession::where('status', 'active')->count();
        $completedSessions = InterviewSession::where('status', 'completed')->count();

        // Calculate growth percentages (last 30 days vs previous 30 days)
        $users30d = User::where('created_at', '>=', now()->subDays(30))->count();
        $users60d = User::where('created_at', '>=', now()->subDays(60))->where('created_at', '<', now()->subDays(30))->count();
        $userGrowth = $users60d > 0 ? (($users30d - $users60d) / $users60d) * 100 : 0;

        $sessions30d = InterviewSession::where('created_at', '>=', now()->subDays(30))->count();
        $sessions60d = InterviewSession::where('created_at', '>=', now()->subDays(60))->where('created_at', '<', now()->subDays(30))->count();
        $sessionGrowth = $sessions60d > 0 ? (($sessions30d - $sessions60d) / $sessions60d) * 100 : 0;

        // Calculate average score and completion rate
        $completedWithScore = InterviewSession::where('status', 'completed')->whereNotNull('score');
        $averageScore = $completedWithScore->avg('score') ?? 0;
        $completionRate = $totalSessions > 0 ? ($completedSessions / $totalSessions) * 100 : 0;

        return [
            'totalUsers' => $totalUsers,
            'totalSessions' => $totalSessions,
            'activeSessions' => $activeSessions,
            'completedSessions' => $completedSessions,
            'userGrowth' => round($userGrowth, 1),
            'sessionGrowth' => round($sessionGrowth, 1),
            'averageScore' => round($averageScore, 1),
            'completionRate' => round($completionRate, 1),
        ];
    }

    private function getRecentSessions()
    {
        return InterviewSession::with(['user'])
            ->latest()
            ->limit(10)
            ->get()
            ->map(function ($session) {
                return [
                    'id' => $session->id,
                    'title' => $session->title ?? 'Untitled Session',
                    'user' => $session->user->name,
                    'status' => $session->status,
                    'created_at' => $session->created_at->format('M d, Y H:i'),
                    'duration' => $session->duration_minutes ? $session->duration_minutes . 'm' : '-',
                    'score' => $session->score,
                ];
            });
    }

    private function getUserGrowthData()
    {
        $data = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $count = User::whereDate('created_at', $date)->count();
            $data[] = [
                'date' => now()->subDays($i)->format('M d'),
                'users' => $count,
            ];
        }
        return $data;
    }

    private function getSessionAnalytics()
    {
        return [
            'byStatus' => InterviewSession::selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status')
                ->toArray(),
            'byDifficulty' => InterviewSession::selectRaw('difficulty, COUNT(*) as count')
                ->whereNotNull('difficulty')
                ->groupBy('difficulty')
                ->pluck('count', 'difficulty')
                ->toArray(),
            'byLanguage' => InterviewSession::selectRaw('programming_language, COUNT(*) as count')
                ->whereNotNull('programming_language')
                ->groupBy('programming_language')
                ->pluck('count', 'programming_language')
                ->toArray(),
        ];
    }

    private function getUserAnalytics()
    {
        return [
            'totalUsers' => User::count(),
            'activeUsers' => User::where('last_login_at', '>=', now()->subDays(30))->count(),
            'newUsersThisMonth' => User::where('created_at', '>=', now()->startOfMonth())->count(),
            'completedOnboarding' => User::where('completed_onboarding', true)->count(),
        ];
    }

    private function getTopPerformers()
    {
        return User::whereHas('interviewSessions', function($query) {
                $query->where('status', 'completed')->whereNotNull('score');
            })
            ->withAvg('interviewSessions as avg_score', 'score')
            ->orderBy('avg_score', 'desc')
            ->limit(5)
            ->get(['id', 'name', 'email'])
            ->map(function($user) {
                return [
                    'name' => $user->name,
                    'email' => $user->email,
                    'avgScore' => round($user->avg_score ?? 0, 1),
                ];
            });
    }

    private function getRealtimeData()
    {
        return [
            'activeUsers' => $this->getActiveUsersCount(),
            'activeSessions' => $this->getActiveSessionsCount(),
            'todayRegistrations' => User::whereDate('created_at', today())->count(),
            'todaySessions' => InterviewSession::whereDate('created_at', today())->count(),
        ];
    }

    private function getActiveUsersCount()
    {
        return User::where('last_login_at', '>=', now()->subMinutes(30))->count();
    }

    private function getActiveSessionsCount()
    {
        return InterviewSession::where('status', 'active')->count();
    }

    private function getTodayStats()
    {
        return [
            'newUsers' => User::whereDate('created_at', today())->count(),
            'newSessions' => InterviewSession::whereDate('created_at', today())->count(),
            'completedSessions' => InterviewSession::whereDate('completed_at', today())->count(),
        ];
    }

    private function getRecentActivity()
    {
        $recentUsers = User::latest()->limit(5)->get(['name', 'email', 'created_at']);
        $recentSessions = InterviewSession::with('user')->latest()->limit(5)->get();

        return [
            'recentUsers' => $recentUsers->map(function($user) {
                return [
                    'type' => 'user_registered',
                    'message' => "{$user->name} registered",
                    'time' => $user->created_at->diffForHumans(),
                ];
            }),
            'recentSessions' => $recentSessions->map(function($session) {
                return [
                    'type' => 'session_created',
                    'message' => "{$session->user->name} started '" . ($session->title ?? 'Untitled Session') . "'",
                    'time' => $session->created_at->diffForHumans(),
                ];
            }),
        ];
    }
}