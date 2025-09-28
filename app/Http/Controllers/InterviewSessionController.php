<?php

namespace App\Http\Controllers;

use App\Models\InterviewSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class InterviewSessionController extends Controller
{
    /**
     * Display a listing of user's interview sessions
     */
    public function index(Request $request)
    {
        $user = $request->user();
        
        $query = InterviewSession::forUser($user->id)
            ->orderBy('created_at', 'desc');

        // Filter by status if provided
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Filter by type if provided
        if ($request->has('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        // Filter by difficulty if provided
        if ($request->has('difficulty') && $request->difficulty !== 'all') {
            $query->where('difficulty', $request->difficulty);
        }

        $sessions = $query->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $sessions,
            'stats' => [
                'total' => InterviewSession::forUser($user->id)->count(),
                'completed' => InterviewSession::forUser($user->id)->completed()->count(),
                'active' => InterviewSession::forUser($user->id)->active()->count(),
                'average_score' => InterviewSession::forUser($user->id)
                    ->completed()
                    ->whereNotNull('score')
                    ->avg('score'),
            ]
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
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 422);
        }

        $session->complete($request->score, $request->feedback);

        return response()->json([
            'success' => true,
            'message' => 'Interview session completed successfully!',
            'data' => $session->fresh()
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