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
            
            // Temporarily return mock data due to PostgreSQL driver issue
            // TODO: Remove this when PostgreSQL PDO driver is installed
            $stats = [
                'totalUsers' => 7,
                'totalSessions' => 15,
                'activeSessions' => 3,
                'completedSessions' => 7,
                'userGrowth' => 25.5,
                'sessionGrowth' => 18.2,
                'averageScore' => 78.5,
            ];
            
            $recentSessions = [
                [
                    'id' => 1,
                    'title' => 'JavaScript Interview',
                    'user' => 'John Doe',
                    'status' => 'completed',
                    'created_at' => 'Oct 3, 2025 14:30',
                    'duration' => '45m',
                    'score' => 85,
                ],
                [
                    'id' => 2,
                    'title' => 'React Components',
                    'user' => 'Jane Smith',
                    'status' => 'active',
                    'created_at' => 'Oct 3, 2025 15:15',
                    'duration' => '-',
                    'score' => null,
                ],
            ];
            
            $userGrowthData = [];
            for ($i = 29; $i >= 0; $i--) {
                $date = now()->subDays($i);
                $userGrowthData[] = [
                    'date' => $date->format('M d'),
                    'users' => rand(0, 3),
                ];
            }
            
            $sessionAnalytics = [
                'byStatus' => [
                    'completed' => 7,
                    'active' => 3,
                    'draft' => 2,
                    'abandoned' => 3,
                ],
                'byDifficulty' => [
                    'easy' => 5,
                    'medium' => 8,
                    'hard' => 2,
                ],
                'byLanguage' => [
                    'JavaScript' => 6,
                    'Python' => 4,
                    'Java' => 3,
                    'React' => 2,
                ],
            ];

            \Log::info('AdminController: Mock data returned successfully');

            return response()->json([
                'success' => true,
                'data' => [
                    'stats' => $stats,
                    'recentSessions' => $recentSessions,
                    'userGrowthData' => $userGrowthData,
                    'sessionAnalytics' => $sessionAnalytics,
                ]
            ]);
        } catch (\Exception $e) {
            \Log::error('AdminController: dashboardData error', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'error' => 'Failed to fetch dashboard data',
                'message' => $e->getMessage()
            ], 500);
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
            // Temporarily return mock data due to PostgreSQL driver issue
            return response()->json([
                'activeUsers' => 2,
                'activeSessions' => 3,
                'todayStats' => [
                    'newUsers' => 1,
                    'newSessions' => 4,
                    'completedSessions' => 2,
                ],
                'recentActivity' => [
                    'recentUsers' => [
                        [
                            'type' => 'user_registered',
                            'message' => 'Alice Johnson registered',
                            'time' => '2 hours ago',
                        ],
                    ],
                    'recentSessions' => [
                        [
                            'type' => 'session_created',
                            'message' => 'Bob Smith started Python Interview',
                            'time' => '1 hour ago',
                        ],
                    ],
                ],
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
        
        // Calculate growth percentages
        $lastMonthUsers = User::where('created_at', '>=', now()->subMonth())->count();
        $userGrowth = $totalUsers > 0 ? ($lastMonthUsers / $totalUsers) * 100 : 0;
        
        $lastMonthSessions = InterviewSession::where('created_at', '>=', now()->subMonth())->count();
        $sessionGrowth = $totalSessions > 0 ? ($lastMonthSessions / $totalSessions) * 100 : 0;

        return [
            'totalUsers' => $totalUsers,
            'totalSessions' => $totalSessions,
            'activeSessions' => $activeSessions,
            'completedSessions' => $completedSessions,
            'userGrowth' => round($userGrowth, 1),
            'sessionGrowth' => round($sessionGrowth, 1),
            'averageScore' => InterviewSession::where('status', 'completed')
                ->whereNotNull('score')
                ->avg('score') ?? 0,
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
            $date = now()->subDays($i);
            $count = User::whereDate('created_at', $date)->count();
            $data[] = [
                'date' => $date->format('M d'),
                'users' => $count,
            ];
        }
        return $data;
    }

    private function getSessionAnalytics()
    {
        return [
            'byStatus' => InterviewSession::select('status', DB::raw('count(*) as count'))
                ->groupBy('status')
                ->get()
                ->pluck('count', 'status')
                ->toArray(),
            'byDifficulty' => InterviewSession::select('difficulty', DB::raw('count(*) as count'))
                ->whereNotNull('difficulty')
                ->groupBy('difficulty')
                ->get()
                ->pluck('count', 'difficulty')
                ->toArray(),
            'byLanguage' => InterviewSession::select('programming_language', DB::raw('count(*) as count'))
                ->whereNotNull('programming_language')
                ->groupBy('programming_language')
                ->get()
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

    private function getPerformanceMetrics()
    {
        $completedSessions = InterviewSession::where('status', 'completed');
        
        return [
            'averageScore' => $completedSessions->avg('score') ?? 0,
            'averageDuration' => $completedSessions->avg('duration_minutes') ?? 0,
            'completionRate' => InterviewSession::count() > 0 
                ? ($completedSessions->count() / InterviewSession::count()) * 100 
                : 0,
            'topPerformers' => User::whereHas('interviewSessions', function($query) {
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
                }),
        ];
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