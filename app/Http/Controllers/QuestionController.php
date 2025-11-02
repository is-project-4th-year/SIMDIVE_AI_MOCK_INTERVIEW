<?php

namespace App\Http\Controllers;

use App\Models\UserQuestion;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class QuestionController extends Controller
{
    private const ML_SERVICE_URL = 'http://127.0.0.1:5001';

    /**
     * Generate and store questions for the authenticated user.
     */
    public function generateQuestions(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $count = min($request->input('count', 5), 10); // Max 10 questions

            // Check if user already has questions
            $existingCount = UserQuestion::where('user_id', $user->id)->count();
            if ($existingCount >= $count) {
                return $this->getUserQuestions();
            }

            // Generate questions using ML service
            $response = Http::timeout(30)->post(self::ML_SERVICE_URL . '/api/questions/generate', [
                'role' => $request->input('role', 'Software Engineer'),
                'difficulty' => $request->input('difficulty', 'medium'),
                'programming_language' => $request->input('language', 'javascript'),
                'count' => $count - $existingCount,
                'missing_skills' => $request->input('missing_skills', []),
                'matched_skills' => $request->input('matched_skills', ['algorithms', 'data structures', 'problem solving'])
            ]);

            if (!$response->successful()) {
                Log::error('ML Service question generation failed', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return response()->json(['error' => 'Failed to generate questions'], 500);
            }

            $mlResponse = $response->json();

            // Store questions in database
            $storedQuestions = [];
            foreach ($mlResponse['data']['questions'] as $question) {
                $storedQuestion = UserQuestion::create([
                    'user_id' => $user->id,
                    'question_id' => UserQuestion::generateQuestionId($user->id),
                    'title' => $question['title'] ?? 'Coding Challenge',
                    'description' => $question['description'] ?? '',
                    'difficulty' => $question['difficulty'] ?? 'medium',
                    'category' => $question['category'] ?? 'algorithms',
                    'skills' => $question['skills'] ? explode(',', $question['skills']) : [],
                    'starter_code' => $question['code_templates'] ?? [
                        'javascript' => 'function solution() {\n    // write your code in JavaScript\n    \n}',
                        'python' => 'def solution():\n    # write your code in Python\n    pass',
                        'java' => 'class Solution {\n    public void solution() {\n        // write your code in Java\n        \n    }\n}',
                    ],
                    'examples' => $question['test_cases'] ?? [],
                    'constraints' => [],
                    'test_cases' => $question['test_cases'] ?? [],
                    'solutions' => $question['solutions'] ?? [],
                ]);

                $storedQuestions[] = $storedQuestion;
            }

            return response()->json([
                'success' => true,
                'questions' => $storedQuestions,
                'count' => count($storedQuestions)
            ]);

        } catch (\Exception $e) {
            Log::error('Question generation error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Internal server error'], 500);
        }
    }

    /**
     * Get questions for the authenticated user.
     */
    public function getUserQuestions(): JsonResponse
    {
        try {
            $user = Auth::user();
            $questions = UserQuestion::where('user_id', $user->id)
                ->orderBy('created_at', 'asc')
                ->get();

            return response()->json([
                'success' => true,
                'questions' => $questions,
                'count' => $questions->count()
            ]);

        } catch (\Exception $e) {
            Log::error('Get user questions error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Internal server error'], 500);
        }
    }

    /**
     * Get a specific question by ID for the authenticated user.
     */
    public function getQuestion(string $questionId): JsonResponse
    {
        try {
            $user = Auth::user();
            $question = UserQuestion::where('user_id', $user->id)
                ->where('question_id', $questionId)
                ->first();

            if (!$question) {
                return response()->json(['error' => 'Question not found'], 404);
            }

            return response()->json([
                'success' => true,
                'question' => $question
            ]);

        } catch (\Exception $e) {
            Log::error('Get question error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Internal server error'], 500);
        }
    }

    /**
     * Execute code for a question.
     */
    public function executeCode(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'question_id' => 'required|string',
                'code' => 'required|string',
                'language' => 'required|string|in:javascript,python,java',
            ]);

            $user = Auth::user();

            // Verify question belongs to user
            $question = UserQuestion::where('user_id', $user->id)
                ->where('question_id', $request->question_id)
                ->first();

            if (!$question) {
                return response()->json(['error' => 'Question not found'], 404);
            }

            // Get test cases from question
            $testCases = $question->test_cases ?? [];

            // Execute code using ML service
            $response = Http::timeout(30)->post(self::ML_SERVICE_URL . '/api/code/execute', [
                'code' => $request->code,
                'language' => $request->language,
                'test_cases' => $testCases
            ]);

            if (!$response->successful()) {
                Log::error('ML Service code execution failed', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                return response()->json(['error' => 'Code execution failed'], 500);
            }

            $result = $response->json();

            return response()->json([
                'success' => true,
                'result' => $result['data'] ?? $result
            ]);

        } catch (\Exception $e) {
            Log::error('Code execution error', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Internal server error'], 500);
        }
    }
}
