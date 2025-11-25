<?php

namespace App\Http\Controllers;

use App\Services\SmartQuestionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class SmartQuestionController extends Controller
{
    protected $questionService;

    public function __construct(SmartQuestionService $questionService)
    {
        $this->questionService = $questionService;
    }

    /**
     * Get questions for interview session
     */
    public function getQuestions(Request $request)
    {
        try {
            $userId = Auth::id();
            
            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'error' => 'User not authenticated'
                ], 401);
            }

            $role = $request->input('role', 'Software Engineer');
            $difficulty = $request->input('difficulty', 'medium');
            $skills = $request->input('skills', []);
            $count = min($request->input('count', 5), 10); // Max 10 questions

            Log::info('Getting smart questions', [
                'user_id' => $userId,
                'role' => $role,
                'difficulty' => $difficulty,
                'count' => $count
            ]);

            $questions = $this->questionService->getQuestionsForSession(
                $userId,
                $role,
                $difficulty,
                $skills,
                $count
            );

            return response()->json([
                'success' => true,
                'questions' => $questions,
                'count' => count($questions),
                'source' => 'smart_cache'
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting smart questions: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mark questions as seen
     */
    public function markAsSeen(Request $request)
    {
        try {
            $userId = Auth::id();
            
            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'error' => 'User not authenticated'
                ], 401);
            }

            $questionIds = $request->input('question_ids', []);
            $sessionId = $request->input('session_id');

            foreach ($questionIds as $questionId) {
                $this->questionService->markQuestionAsSeen($userId, $questionId, $sessionId);
            }

            return response()->json([
                'success' => true,
                'message' => 'Questions marked as seen'
            ]);

        } catch (\Exception $e) {
            Log::error('Error marking questions as seen: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update question completion
     */
    public function updateCompletion(Request $request)
    {
        try {
            $userId = Auth::id();
            
            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'error' => 'User not authenticated'
                ], 401);
            }

            $questionId = $request->input('question_id');
            $score = $request->input('score', 0);
            $timeSpent = $request->input('time_spent', 0);

            $this->questionService->updateQuestionCompletion(
                $userId,
                $questionId,
                $score,
                $timeSpent
            );

            return response()->json([
                'success' => true,
                'message' => 'Question completion updated'
            ]);

        } catch (\Exception $e) {
            Log::error('Error updating question completion: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
