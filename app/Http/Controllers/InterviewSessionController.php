<?php

namespace App\Http\Controllers;

use App\Models\InterviewSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class InterviewSessionController extends Controller
{
    /**
     * Display a listing of user's interview sessions
     */
    public function index(Request $request)
    {
        $user = $request->user();
        
        $query = InterviewSession::forUser($user->id);

        // Date range filters
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        if ($dateFrom) {
            $query->where('created_at', '>=', Carbon::parse($dateFrom)->startOfDay());
        }
        if ($dateTo) {
            $query->where('created_at', '<=', Carbon::parse($dateTo)->endOfDay());
        }

        // Quick filters
        if (($status = $request->input('status')) && $status !== 'all') {
            $query->where('status', $status);
        }
        if (($type = $request->input('type')) && $type !== 'all') {
            $query->where('type', $type);
        }
        if (($difficulty = $request->input('difficulty')) && $difficulty !== 'all') {
            $query->where('difficulty', $difficulty);
        }

        // Full-text-ish search across a few fields
        if ($search = trim((string)$request->input('q', ''))) {
            $query->where(function($q) use ($search) {
                $q->where('title', 'ILIKE', "%$search%")
                  ->orWhere('type', 'ILIKE', "%$search%")
                  ->orWhere('company_name', 'ILIKE', "%$search%")
                  ->orWhere('position_title', 'ILIKE', "%$search%");
            });
        }

        // Sorting (whitelist)
        $allowedSort = ['created_at', 'score', 'duration_minutes'];
        $sortBy = $request->input('sort_by', 'created_at');
        $sortDir = strtolower($request->input('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        if (!in_array($sortBy, $allowedSort, true)) {
            $sortBy = 'created_at';
        }
        $query->orderBy($sortBy, $sortDir);

        // Pagination with bounds
        $perPage = (int) $request->input('per_page', 10);
        if ($perPage < 5) $perPage = 5;
        if ($perPage > 100) $perPage = 100;

        $sessions = $query->paginate($perPage);

        // Stats
        $base = InterviewSession::forUser($user->id);
        $stats = [
            'total' => (clone $base)->count(),
            'completed' => (clone $base)->where('status', 'completed')->count(),
            'active' => (clone $base)->where('status', 'active')->count(),
            'average_score' => (clone $base)->where('status', 'completed')->whereNotNull('score')->avg('score'),
        ];

        return response()->json([
            'success' => true,
            'data' => $sessions,
            'stats' => $stats,
        ]);
    }

    /**
     * Store a newly created interview session
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'nullable|string|max:255',
            'type' => 'required|in:technical,behavioral',
            'difficulty' => 'required|in:easy,medium,hard',
            'programming_language' => 'nullable|string|max:50',
            'time_limit_minutes' => 'nullable|integer|min:15|max:180',
            'problem_statement' => 'nullable|string',
            'job_description' => 'nullable|string',
            'company_name' => 'nullable|string|max:255',
            'position_title' => 'nullable|string|max:255',
            'generate_from_profile' => 'boolean',
            'is_practice' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();

        // Check if user has any active sessions
        $activeSession = InterviewSession::forUser($user->id)->active()->first();
        if ($activeSession) {
            return response()->json([
                'success' => false,
                'message' => 'You already have an active interview session. Please complete or abandon it first.',
                'active_session' => $activeSession
            ], 409);
        }

        $session = InterviewSession::create([
            'user_id' => $user->id,
            'title' => $request->title ?? $this->generateSessionTitle($request),
            'type' => $request->type,
            'difficulty' => $request->difficulty,
            'programming_language' => $request->programming_language,
            'time_limit_minutes' => $request->time_limit_minutes ?? 60,
            'problem_statement' => $request->problem_statement,
            'job_description' => $request->job_description,
            'company_name' => $request->company_name,
            'position_title' => $request->position_title,
            'generate_from_profile' => $request->generate_from_profile ?? false,
            'is_practice' => $request->is_practice ?? true,
            'status' => 'draft',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Interview session created successfully!',
            'data' => $session->load('user')
        ], 201);
    }

    /**
     * Display the specified interview session
     */
    public function show(Request $request, InterviewSession $session)
    {
        // Check if user owns this session
        if ($session->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this interview session.'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $session->load('user')
        ]);
    }

    /**
     * Update the specified interview session
     */
    public function update(Request $request, InterviewSession $session)
    {
        // Check if user owns this session
        if ($session->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this interview session.'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'nullable|string|max:255',
            'user_code' => 'nullable|string',
            'notes' => 'nullable|string',
            'problem_statement' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $session->update($validator->validated());

        return response()->json([
            'success' => true,
            'message' => 'Interview session updated successfully!',
            'data' => $session->fresh()
        ]);
    }

    /**
     * Remove the specified interview session
     */
    public function destroy(Request $request, InterviewSession $session)
    {
        // Check if user owns this session
        if ($session->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this interview session.'
            ], 403);
        }

        // Don't allow deletion of active sessions
        if ($session->status === 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete an active interview session. Please complete or abandon it first.'
            ], 409);
        }

        $session->delete();

        return response()->json([
            'success' => true,
            'message' => 'Interview session deleted successfully!'
        ]);
    }

    /**
     * Start an interview session
     */
    public function start(Request $request, InterviewSession $session)
    {
        // Check if user owns this session
        if ($session->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this interview session.'
            ], 403);
        }

        // Check if session can be started
        if (!in_array($session->status, ['draft', 'paused'])) {
            return response()->json([
                'success' => false,
                'message' => 'This interview session cannot be started.'
            ], 409);
        }

        $session->start();

        return response()->json([
            'success' => true,
            'message' => 'Interview session started successfully!',
            'data' => $session->fresh()
        ]);
    }

    /**
     * Complete an interview session
     */
    public function complete(Request $request, InterviewSession $session)
    {
        // Check if user owns this session
        if ($session->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this interview session.'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'score' => 'nullable|integer|min:0|max:100',
            'feedback' => 'nullable|array',
            'answers' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        // Generate AI feedback using ML service - PER QUESTION evaluation
        $aiFeedback = null;
        $questionEvaluations = [];
        
        try {
            $mlServiceUrl = env('ML_SERVICE_URL', 'http://localhost:5001');
            
            // Prepare answers for feedback generation
            $answers = $request->answers ?? $session->answers ?? [];
            $overallScore = $request->score ?? 0;
            
            // Get questions from session
            $questions = $session->questions ?? [];
            
            // Evaluate EACH question individually with CodeBERT + CodeT5
            foreach ($answers as $questionId => $answer) {
                if (!empty($answer['code'])) {
                    try {
                        // Find the corresponding question
                        $questionIndex = (int) str_replace('question_', '', $questionId);
                        $question = $questions[$questionIndex] ?? null;
                        
                        if ($question) {
                            // Call ML service to evaluate this specific question
                            $evalResponse = \Illuminate\Support\Facades\Http::timeout(30)->post("{$mlServiceUrl}/api/code/evaluate", [
                                'user_code' => $answer['code'],
                                'reference_code' => $question['starterCode'][$answer['language']] ?? '',
                                'question' => $question['question'] ?? $question['title'] ?? 'Question',
                            ]);

                            if ($evalResponse->successful()) {
                                $evaluation = $evalResponse->json()['data'] ?? null;
                                if ($evaluation) {
                                    $questionEvaluations[$questionId] = [
                                        'question_title' => $question['title'] ?? "Question " . ($questionIndex + 1),
                                        'similarity_score' => $evaluation['similarity_score'] ?? 0,
                                        'code_quality' => $evaluation['code_quality'] ?? [],
                                        'feedback' => $evaluation['feedback'] ?? 'No feedback available',
                                        'feedback_category' => $evaluation['feedback_category'] ?? 'General',
                                        'overall_score' => $evaluation['overall_score'] ?? 0,
                                    ];
                                    
                                    \Illuminate\Support\Facades\Log::info("Question {$questionId} evaluated", [
                                        'similarity' => $evaluation['similarity_score'] ?? 0,
                                        'feedback_category' => $evaluation['feedback_category'] ?? 'General'
                                    ]);
                                }
                            }
                        }
                    } catch (\Exception $e) {
                        \Illuminate\Support\Facades\Log::warning("Failed to evaluate question {$questionId}", [
                            'error' => $e->getMessage()
                        ]);
                    }
                }
            }
            
            // Generate overall session feedback
            $answersArray = [];
            foreach ($answers as $questionId => $answer) {
                $answersArray[] = [
                    'completed' => $answer['completed'] ?? false,
                    'code' => $answer['code'] ?? '',
                    'score' => $answer['score'] ?? 0,
                    'language' => $answer['language'] ?? 'python',
                ];
            }
            
            if (!empty($answersArray)) {
                $response = \Illuminate\Support\Facades\Http::timeout(60)->post("{$mlServiceUrl}/api/feedback/generate", [
                    'answers' => $answersArray,
                    'overall_score' => $overallScore,
                ]);

                if ($response->successful()) {
                    $aiFeedback = $response->json()['feedback'] ?? null;
                    \Illuminate\Support\Facades\Log::info('Overall AI feedback generated successfully');
                } else {
                    \Illuminate\Support\Facades\Log::warning('ML service feedback generation failed', [
                        'status' => $response->status(),
                        'body' => $response->body()
                    ]);
                }
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to generate AI feedback', [
                'error' => $e->getMessage()
            ]);
        }

        // Merge AI feedback with provided feedback
        $finalFeedback = array_merge(
            $request->feedback ?? [],
            $aiFeedback ? ['ai_insights' => $aiFeedback] : [],
            !empty($questionEvaluations) ? ['question_evaluations' => $questionEvaluations] : []
        );

        $session->complete($request->score, $finalFeedback);

        return response()->json([
            'success' => true,
            'message' => 'Interview session completed successfully!',
            'data' => $session->fresh(),
            'ai_feedback_generated' => !is_null($aiFeedback)
        ]);
    }

    /**
     * Pause an interview session
     */
    public function pause(Request $request, InterviewSession $session)
    {
        // Check if user owns this session
        if ($session->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this interview session.'
            ], 403);
        }

        if ($session->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Only active sessions can be paused.'
            ], 409);
        }

        $session->pause();

        return response()->json([
            'success' => true,
            'message' => 'Interview session paused successfully!',
            'data' => $session->fresh()
        ]);
    }

    /**
     * Resume an interview session
     */
    public function resume(Request $request, InterviewSession $session)
    {
        // Check if user owns this session
        if ($session->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this interview session.'
            ], 403);
        }

        if ($session->status !== 'paused') {
            return response()->json([
                'success' => false,
                'message' => 'Only paused sessions can be resumed.'
            ], 409);
        }

        $session->resume();

        return response()->json([
            'success' => true,
            'message' => 'Interview session resumed successfully!',
            'data' => $session->fresh()
        ]);
    }

    /**
     * Abandon an interview session
     */
    public function abandon(Request $request, InterviewSession $session)
    {
        // Check if user owns this session
        if ($session->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this interview session.'
            ], 403);
        }

        if (!in_array($session->status, ['active', 'paused'])) {
            return response()->json([
                'success' => false,
                'message' => 'Only active or paused sessions can be abandoned.'
            ], 409);
        }

        $session->abandon();

        return response()->json([
            'success' => true,
            'message' => 'Interview session abandoned.',
            'data' => $session->fresh()
        ]);
    }

    /**
     * Update code in an interview session
     */
    public function updateCode(Request $request, InterviewSession $session)
    {
        // Check if user owns this session
        if ($session->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this interview session.'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'code' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $session->updateCode($request->code);

        return response()->json([
            'success' => true,
            'message' => 'Code updated successfully!',
            'data' => $session->fresh()
        ]);
    }

    /**
     * Analytics endpoint for interview sessions
     */
    public function analytics(Request $request)
    {
        $user = $request->user();

        $days = (int) $request->input('days', 30);
        if ($days < 1) $days = 1;
        if ($days > 180) $days = 180;

        $from = Carbon::now()->subDays($days)->startOfDay();

        $base = InterviewSession::forUser($user->id)->where('created_at', '>=', $from);

        $totals = [
            'total' => (clone $base)->count(),
            'completed' => (clone $base)->where('status', 'completed')->count(),
            'active' => (clone $base)->where('status', 'active')->count(),
            'paused' => (clone $base)->where('status', 'paused')->count(),
            'abandoned' => (clone $base)->where('status', 'abandoned')->count(),
            'avg_score' => (clone $base)->where('status', 'completed')->whereNotNull('score')->avg('score'),
            'avg_duration' => (clone $base)->whereNotNull('duration_minutes')->avg('duration_minutes'),
        ];

        // Distribution by status/type/difficulty
        $byStatus = (clone $base)
            ->select('status', DB::raw('COUNT(*) as c'))
            ->groupBy('status')
            ->pluck('c', 'status');

        $byType = (clone $base)
            ->select('type', DB::raw('COUNT(*) as c'))
            ->groupBy('type')
            ->pluck('c', 'type');

        $byDifficulty = (clone $base)
            ->select('difficulty', DB::raw('COUNT(*) as c'))
            ->groupBy('difficulty')
            ->pluck('c', 'difficulty');

        // Time-series over last N days
        $timeseries = (clone $base)
            ->select(DB::raw("DATE(created_at) as d"),
                     DB::raw('COUNT(*) as total'),
                     DB::raw('AVG(CASE WHEN status = \'completed\' THEN score END) as avg_score_completed'))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy(DB::raw('DATE(created_at)'))
            ->get();

        return response()->json([
            'success' => true,
            'from' => $from->toDateString(),
            'days' => $days,
            'totals' => $totals,
            'by_status' => $byStatus,
            'by_type' => $byType,
            'by_difficulty' => $byDifficulty,
            'timeseries' => $timeseries,
        ]);
    }

    /**
     * Save answer for a question in the session
     */
    public function saveAnswer(Request $request, InterviewSession $session)
    {
        // Check if user owns this session
        if ($session->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this interview session.'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'question_id' => 'required|string',
            'answer' => 'required|array',
            'answer.code' => 'nullable|string',
            'answer.language' => 'nullable|string',
            'answer.completed' => 'boolean',
            'answer.executionResults' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        // Get existing answers or initialize
        $answers = $session->answers ?? [];
        
        // Update or add the answer
        $answers[$request->question_id] = $request->answer;
        
        // Save to session
        $session->answers = $answers;
        $session->save();

        return response()->json([
            'success' => true,
            'message' => 'Answer saved successfully!',
            'data' => $session->fresh()
        ]);
    }

    /**
     * Get all answers for a session
     */
    public function getAnswers(Request $request, InterviewSession $session)
    {
        // Check if user owns this session
        if ($session->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this interview session.'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $session->answers ?? []
        ]);
    }

    /**
     * Evaluate code with CodeBERT similarity and maintainability metrics
     */
    public function evaluateCode(Request $request, InterviewSession $session)
    {
        // Check if user owns this session
        if ($session->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this interview session.'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'user_code' => 'required|string',
            'reference_code' => 'required|string',
            'question' => 'required|string',
            'question_id' => 'nullable|string',
            'skills' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Call ML service for code evaluation
            $mlServiceUrl = env('ML_SERVICE_URL', 'http://localhost:5000');
            $response = \Illuminate\Support\Facades\Http::timeout(30)->post("{$mlServiceUrl}/api/code/evaluate", [
                'user_code' => $request->user_code,
                'reference_code' => $request->reference_code,
                'question' => $request->question,
            ]);

            if (!$response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => 'ML service evaluation failed',
                    'error' => $response->json()['error'] ?? 'Unknown error'
                ], 500);
            }

            $evaluation = $response->json()['data'];

            // Update session with evaluation metrics
            $session->update([
                'similarity_score' => $evaluation['similarity_score'],
                'maintainability_index' => $evaluation['code_quality']['maintainability_index'],
                'feedback_category' => $evaluation['feedback_category'],
                'ai_feedback' => $evaluation['feedback'],
                'code_quality_metrics' => $evaluation['code_quality'],
                'overall_evaluation_score' => $evaluation['overall_score'],
            ]);

            // Update skill performance if skills provided
            if ($request->skills && !empty($request->skills)) {
                $skillPerformance = $session->skill_performance ?? [];
                
                foreach ($request->skills as $skill) {
                    if (!isset($skillPerformance[$skill])) {
                        $skillPerformance[$skill] = [
                            'similarity' => [],
                            'maintainability' => []
                        ];
                    }
                    
                    $skillPerformance[$skill]['similarity'][] = $evaluation['similarity_score'];
                    $skillPerformance[$skill]['maintainability'][] = $evaluation['code_quality']['maintainability_index'];
                }
                
                $session->skill_performance = $skillPerformance;
                $session->save();
            }

            return response()->json([
                'success' => true,
                'message' => 'Code evaluated successfully!',
                'data' => [
                    'evaluation' => $evaluation,
                    'session' => $session->fresh()
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Code evaluation failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user performance analytics
     */
    public function userAnalytics(Request $request)
    {
        $user = $request->user();
        $analytics = $user->getPerformanceAnalytics();

        return response()->json([
            'success' => true,
            'data' => $analytics
        ]);
    }

    /**
     * Get leaderboard
     */
    public function leaderboard(Request $request)
    {
        $limit = (int) $request->input('limit', 10);
        if ($limit < 5) $limit = 5;
        if ($limit > 50) $limit = 50;

        $leaderboard = \App\Models\User::getLeaderboard($limit);

        return response()->json([
            'success' => true,
            'data' => $leaderboard
        ]);
    }

    /**
     * Generate a session title based on request data
     */
    private function generateSessionTitle(Request $request)
    {
        $company = $request->company_name ? $request->company_name . ' ' : '';
        $position = $request->position_title ? $request->position_title . ' ' : '';
        $type = ucfirst($request->type);
        $difficulty = ucfirst($request->difficulty);
        
        if ($company && $position) {
            return "{$company}{$position}- {$type} Interview ({$difficulty})";
        } elseif ($company) {
            return "{$company}{$type} Interview ({$difficulty})";
        } elseif ($position) {
            return "{$position}{$type} Interview ({$difficulty})";
        } else {
            return "{$type} Interview ({$difficulty}) - " . now()->format('M d, Y');
        }
    }
}