<?php

namespace App\Http\Controllers;

use App\Models\UserAttemptedQuestion;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class UserAttemptedQuestionController extends Controller
{
    /**
     * Store a newly attempted question
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            
            $validated = $request->validate([
                'question_id' => 'required|string',
                'question_title' => 'required|string',
                'category' => 'nullable|string',
                'difficulty' => 'nullable|string',
                'question_description' => 'nullable|string',
                'user_code' => 'required|string',
                'language' => 'required|string',
                'execution_result' => 'nullable|array',
                'time_spent_seconds' => 'nullable|integer|min:0',
                'solved' => 'nullable|boolean',
                'score' => 'nullable|integer|min:0|max:100',
                'test_results' => 'nullable|array',
            ]);

            $attempt = UserAttemptedQuestion::recordAttempt(
                userId: $user->id,
                questionId: $validated['question_id'],
                questionTitle: $validated['question_title'],
                userCode: $validated['user_code'],
                language: $validated['language'],
                executionResult: $validated['execution_result'] ?? null,
                timeSpent: $validated['time_spent_seconds'] ?? 0,
                solved: $validated['solved'] ?? false,
                score: $validated['score'] ?? 0,
                testResults: $validated['test_results'] ?? null,
                category: $validated['category'] ?? null,
                difficulty: $validated['difficulty'] ?? null,
                description: $validated['question_description'] ?? null
            );

            Log::info('Question attempt recorded', [
                'user_id' => $user->id,
                'question_id' => $validated['question_id'],
                'solved' => $validated['solved'] ?? false,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Question attempt recorded successfully',
                'data' => $attempt
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error recording question attempt', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to record question attempt'
            ], 500);
        }
    }

    /**
     * Get all attempted questions for the authenticated user
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            
            $query = UserAttemptedQuestion::where('user_id', $user->id);

            // Filter by solved status
            if ($request->has('solved')) {
                $query->where('solved', $request->boolean('solved'));
            }

            // Filter by difficulty
            if ($request->has('difficulty') && $request->difficulty !== 'all') {
                $query->where('difficulty', $request->difficulty);
            }

            // Filter by category
            if ($request->has('category') && $request->category !== 'all') {
                $query->where('category', $request->category);
            }

            // Search by title
            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('question_title', 'ILIKE', "%$search%")
                      ->orWhere('question_description', 'ILIKE', "%$search%");
                });
            }

            // Sorting
            $sortBy = $request->input('sort_by', 'created_at');
            $sortDir = $request->input('sort_dir', 'desc') === 'asc' ? 'asc' : 'desc';
            $query->orderBy($sortBy, $sortDir);

            // Pagination
            $perPage = (int) $request->input('per_page', 20);
            if ($perPage < 5) $perPage = 5;
            if ($perPage > 100) $perPage = 100;

            $attempts = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $attempts
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching attempted questions', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch attempted questions'
            ], 500);
        }
    }

    /**
     * Get a specific attempted question
     */
    public function show(Request $request, UserAttemptedQuestion $attempt): JsonResponse
    {
        try {
            // Check authorization
            if ($attempt->user_id !== $request->user()->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 403);
            }

            return response()->json([
                'success' => true,
                'data' => $attempt
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching attempted question', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch attempted question'
            ], 500);
        }
    }

    /**
     * Get user's question statistics
     */
    public function stats(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $stats = UserAttemptedQuestion::getUserStats($user->id);

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching user stats', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch user statistics'
            ], 500);
        }
    }

    /**
     * Get attempted question IDs (for excluding from new questions)
     */
    public function attemptedIds(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $attemptedIds = UserAttemptedQuestion::getAttemptedQuestionIds($user->id);

            return response()->json([
                'success' => true,
                'data' => $attemptedIds,
                'count' => count($attemptedIds)
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching attempted question IDs', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch attempted question IDs'
            ], 500);
        }
    }

    /**
     * Delete an attempted question record
     */
    public function destroy(Request $request, UserAttemptedQuestion $attempt): JsonResponse
    {
        try {
            // Check authorization
            if ($attempt->user_id !== $request->user()->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 403);
            }

            $attempt->delete();

            return response()->json([
                'success' => true,
                'message' => 'Attempted question record deleted successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Error deleting attempted question', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete attempted question'
            ], 500);
        }
    }
}
