<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\InterviewSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class AdminDashboardController extends Controller
{
    public function index()
    {
        try {
            $stats = $this->getDashboardStats();
            $recentSessions = $this->getRecentSessions();
            $userGrowthData = $this->getUserGrowthData();
            $sessionAnalytics = $this->getSessionAnalytics();
            $topPerformers = $this->getTopPerformers();
            $recentActivity = $this->getRecentActivity();
            $mlMetrics = $this->getMLMetrics();

            return view('admin.dashboard', compact(
                'stats',
                'recentSessions',
                'userGrowthData',
                'sessionAnalytics',
                'topPerformers',
                'recentActivity',
                'mlMetrics'
            ));
        } catch (\Exception $e) {
            \Log::error('Admin Dashboard Error: ' . $e->getMessage());
            
            // For debugging - return simple admin dashboard
            $stats = [
                'totalUsers' => User::count(),
                'totalSessions' => InterviewSession::count(),
                'activeSessions' => InterviewSession::where('status', 'active')->count(),
                'completedSessions' => InterviewSession::where('status', 'completed')->count(),
                'userGrowth' => 0,
                'sessionGrowth' => 0,
                'averageScore' => 0,
            ];
            $recentSessions = [];
            $userGrowthData = [];
            $sessionAnalytics = [
                'byStatus' => [],
                'byDifficulty' => [],
                'byLanguage' => [],
            ];
            $topPerformers = [];
            $recentActivity = [];
            $mlMetrics = $this->getMLMetrics();

            return view('admin.dashboard', compact(
                'stats',
                'recentSessions',
                'userGrowthData',
                'sessionAnalytics',
                'topPerformers',
                'recentActivity',
                'mlMetrics'
            ));
        }
    }

    public function users(Request $request)
    {
        $query = User::with(['profile', 'interviewSessions'])
            ->withCount('interviewSessions');

        // Search functionality
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by admin status
        if ($request->has('filter') && $request->filter !== 'all') {
            if ($request->filter === 'admin') {
                $query->where('is_admin', true);
            } elseif ($request->filter === 'user') {
                $query->where('is_admin', false);
            } elseif ($request->filter === 'verified') {
                $query->whereNotNull('email_verified_at');
            } elseif ($request->filter === 'unverified') {
                $query->whereNull('email_verified_at');
            }
        }

        // Sorting
        $sortField = $request->get('sort', 'created_at');
        $sortOrder = $request->get('order', 'desc');

        $allowedSortFields = ['name', 'email', 'created_at', 'last_login_at', 'role'];
        if (in_array($sortField, $allowedSortFields)) {
            $query->orderBy($sortField, $sortOrder);
        }

        $users = $query->paginate(15);

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'filters' => $request->only(['search', 'filter', 'sort', 'order'])
        ]);
    }

    public function sessions(Request $request)
    {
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

        // Calculate stats
        $stats = [
            'total' => InterviewSession::count(),
            'completed' => InterviewSession::where('status', 'completed')->count(),
            'active' => InterviewSession::where('status', 'active')->count(),
            'avg_score' => InterviewSession::where('status', 'completed')
                ->whereNotNull('score')
                ->avg('score') ?? 0,
        ];

        return view('admin.sessions.index', [
            'sessions' => $sessions,
            'stats' => $stats,
            'filters' => $request->only(['status', 'date_from', 'date_to', 'search']),
            'statusOptions' => ['all', 'draft', 'active', 'paused', 'completed', 'abandoned'],
        ]);
    }

    public function showSession(InterviewSession $session)
    {
        $session->load('user');
        return view('admin.sessions.show', compact('session'));
    }

    public function resetSession(InterviewSession $session)
    {
        $session->update([
            'score' => null,
            'status' => 'draft',
            'completed_at' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Session reset successfully'
        ]);
    }

    public function deleteSession(InterviewSession $session)
    {
        $session->delete();

        return response()->json([
            'success' => true,
            'message' => 'Session deleted successfully'
        ]);
    }

    public function analytics()
    {
        $stats = $this->getDashboardStats();
        $userGrowthData = $this->getUserGrowthData();
        $sessionAnalytics = $this->getSessionAnalytics();
        $topPerformers = $this->getTopPerformers();

        return view('admin.analytics.index', compact(
            'stats',
            'userGrowthData',
            'sessionAnalytics',
            'topPerformers'
        ));
    }

    public function mlPerformance(Request $request)
    {
        // Fetch ML metrics from ML service
        $mlServiceUrl = env('ML_SERVICE_URL', 'http://127.0.0.1:5001/api');
        $days = $request->get('days', 7);
        $timeout = (int)env('ML_SERVICE_TIMEOUT', 30);
        
        $metrics = null;
        $serviceStatus = 'offline';
        $lastChecked = now();
        
        try {
            $endpoint = "{$mlServiceUrl}/metrics/all?days={$days}";
            $response = Http::timeout($timeout)->get($endpoint);
            
            if ($response->successful()) {
                $responseData = $response->json();
                if (isset($responseData['data'])) {
                    $metrics = $responseData['data'];
                    $serviceStatus = 'online';
                    \Log::info('ML Service metrics fetched successfully', ['metrics' => array_keys($metrics)]);
                } else {
                    \Log::warning('ML Service response missing data field', ['response' => $responseData]);
                }
            } else {
                \Log::warning("ML Service returned status {$response->status()}: {$response->body()}");
            }
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            \Log::error("ML Service connection failed: {$e->getMessage()}");
        } catch (\Exception $e) {
            \Log::error("ML Service error: {$e->getMessage()}");
        }
        
        // Get standard ML metrics from database
        $mlMetrics = $this->getMLMetrics();
        
        return view('admin.ml-performance', [
            'metrics' => $metrics,
            'mlMetrics' => $mlMetrics,
            'selectedPeriod' => $days,
            'mlServiceUrl' => $mlServiceUrl,
            'serviceStatus' => $serviceStatus,
            'lastChecked' => $lastChecked
        ]);
    }

    public function settings()
    {
        return view('admin.settings.index');
    }

    public function realtimeData()
    {
        return response()->json([
            'totalUsers' => User::count(),
            'totalSessions' => InterviewSession::count(),
            'activeUsers' => $this->getActiveUsersCount(),
            'activeSessions' => $this->getActiveSessionsCount(),
            'todayRegistrations' => User::whereDate('created_at', today())->count(),
            'todaySessions' => InterviewSession::whereDate('created_at', today())->count(),
            'userGrowth' => $this->calculateUserGrowth(),
            'sessionGrowth' => $this->calculateSessionGrowth(),
            'averageScore' => $this->getAverageScore(),
            'recentActivity' => $this->getRecentActivity(),
        ]);
    }

    private function calculateUserGrowth()
    {
        $lastMonth = User::whereBetween('created_at', [now()->subDays(30), now()])->count();
        $previousMonth = User::whereBetween('created_at', [now()->subDays(60), now()->subDays(30)])->count();

        if ($previousMonth == 0) return 0;
        return round((($lastMonth - $previousMonth) / $previousMonth) * 100, 1);
    }

    private function calculateSessionGrowth()
    {
        $lastMonth = InterviewSession::whereBetween('created_at', [now()->subDays(30), now()])->count();
        $previousMonth = InterviewSession::whereBetween('created_at', [now()->subDays(60), now()->subDays(30)])->count();

        if ($previousMonth == 0) return 0;
        return round((($lastMonth - $previousMonth) / $previousMonth) * 100, 1);
    }

    private function getAverageScore()
    {
        return InterviewSession::whereNotNull('score')->avg('score') ?? 0;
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
                    'title' => $session->title,
                    'user' => $session->user ? $session->user->name : 'Unknown',
                    'status' => $session->status,
                    'created_at' => $session->created_at->format('M d, Y H:i'),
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
                        'avgScore' => round($user->avg_score, 1),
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
                    'avgScore' => round($user->avg_score, 1),
                ];
            });
    }

    public function getRecentActivity()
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
            })->toArray(),
            'recentSessions' => $recentSessions->map(function($session) {
                return [
                    'type' => 'session_created',
                    'message' => "{$session->user->name} started '{$session->title}'",
                    'time' => $session->created_at->diffForHumans(),
                ];
            })->toArray(),
        ];
    }

    // User CRUD Operations
    public function storeUser(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,user,instructor',
            'email_verified' => 'boolean'
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'is_admin' => $request->role === 'admin',
            'email_verified_at' => $request->email_verified ? now() : null,
        ]);

        return response()->json([
            'success' => true,
            'user' => $user,
            'message' => 'User created successfully'
        ]);
    }

    public function updateUser(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'role' => 'required|in:admin,user,instructor',
        ]);

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
            'is_admin' => $request->role === 'admin',
        ]);

        return response()->json([
            'success' => true,
            'user' => $user,
            'message' => 'User updated successfully'
        ]);
    }

    public function destroyUser(User $user)
    {
        // Prevent deleting the current admin user
        if ($user->id === Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete your own account'
            ], 403);
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully'
        ]);
    }

    public function updateUserRole(Request $request, User $user)
    {
        $request->validate([
            'role' => 'required|in:admin,user,instructor',
        ]);

        $user->update([
            'role' => $request->role,
            'is_admin' => $request->role === 'admin',
        ]);

        return response()->json([
            'success' => true,
            'user' => $user,
            'message' => 'User role updated successfully'
        ]);
    }

    public function toggleUserVerification(User $user)
    {
        $user->update([
            'email_verified_at' => $user->email_verified_at ? null : now(),
        ]);

        return response()->json([
            'success' => true,
            'user' => $user,
            'message' => 'User verification status updated successfully'
        ]);
    }

    /**
     * Get ML metrics for admin dashboard
     * Tracks: Skill extraction, Code evaluation, Feedback generation
     */
    private function getMLMetrics()
    {
        $completedSessions = InterviewSession::where('status', 'completed')->whereNotNull('score');
        $totalSessions = InterviewSession::count();
        $verifiedUsers = User::whereNotNull('email_verified_at')->count();
        $usersWithSkills = User::whereNotNull('skills_extracted_at')->count();
        
        // Use completed sessions (not just those with feedback) as denominator
        $totalCompletedSessions = InterviewSession::where('status', 'completed')->count();
        $sessionsWithFeedback = InterviewSession::where('status', 'completed')->whereNotNull('feedback')->count();

        // Calculate percentages with 100% cap
        $skillExtractionRate = $verifiedUsers > 0 ? min(100, ($usersWithSkills / $verifiedUsers) * 100) : 0;
        $codeEvalRate = $totalSessions > 0 ? min(100, ($completedSessions->count() / $totalSessions) * 100) : 0;
        $feedbackRate = $totalCompletedSessions > 0 ? min(100, ($sessionsWithFeedback / $totalCompletedSessions) * 100) : 0;

        return [
            'skillExtraction' => [
                'active' => true,
                'processed' => $usersWithSkills,
                'total' => $verifiedUsers,
                'completion_rate' => round($skillExtractionRate, 1),
                'description' => 'Resume & job description analysis',
            ],
            'codeEvaluation' => [
                'active' => true,
                'evaluated' => $completedSessions->count(),
                'total' => $totalSessions,
                'completion_rate' => round($codeEvalRate, 1),
                'average_score' => round($completedSessions->avg('score') ?? 0, 1),
                'description' => 'Code quality & similarity analysis',
            ],
            'feedbackGeneration' => [
                'active' => true,
                'generated' => $sessionsWithFeedback,
                'total' => $totalCompletedSessions,
                'completion_rate' => round($feedbackRate, 1),
                'description' => 'Personalized interview feedback',
            ],
            'systemHealth' => [
                'status' => 'operational',
                'sessions_per_hour' => $this->calculateThroughput(),
                'average_latency_ms' => $completedSessions->count() > 0 ? max(0, round($this->calculateLatency($completedSessions), 0)) : 0,
                'model_version' => env('ML_MODEL_VERSION', '1.0.0'),
                'description' => 'System performance & health',
            ],
        ];
    }

    /**
     * Calculate average latency in milliseconds
     * Only for completed sessions with valid timestamps
     */
    private function calculateLatency($sessions)
    {
        if ($sessions->count() === 0) return 0;
        
        // Get all sessions and filter in memory
        $allSessions = $sessions->get();
        $validSessions = $allSessions->filter(function($session) {
            return $session->created_at && $session->completed_at && 
                   $session->completed_at->greaterThan($session->created_at);
        });
        
        if ($validSessions->count() === 0) return 0;
        
        $totalLatency = $validSessions->sum(function($session) {
            return $session->completed_at->diffInMilliseconds($session->created_at);
        });
        
        return $totalLatency / $validSessions->count();
    }

    /**
     * Calculate throughput: sessions processed per hour
     */
    private function calculateThroughput()
    {
        $lastHour = InterviewSession::where('completed_at', '>=', now()->subHour())->count();
        return $lastHour;
    }
}
