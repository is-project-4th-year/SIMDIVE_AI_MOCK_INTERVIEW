<?php

namespace App\Services;

use App\Models\QuestionBank;
use App\Models\UserQuestionHistory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class SmartQuestionService
{
    /**
     * UNIVERSAL SOLUTION GENERATOR
     * Automatically generates solutions for ANY question in all languages
     */

    private $languages = ['javascript', 'python', 'java', 'cpp', 'c'];
    private $patterns = [];

    public function __construct()
    {
        $this->initializePatterns();
    }

    /**
     * Get questions for interview session
     * 
     * Strategy:
     * 1. Try to get from cache (fastest)
     * 2. Try to get from database (80%)
     * 3. Generate with LLM if needed (20%)
     * 4. Auto-generate solutions for all languages
     * 5. Cache LLM-generated questions
     */
    public function getQuestionsForSession(
        int $userId,
        string $role = 'Software Engineer',
        string $difficulty = 'medium',
        array $skills = [],
        int $count = 5
    ): array {
        Log::info('SmartQuestionService: Getting questions', [
            'user_id' => $userId,
            'role' => $role,
            'difficulty' => $difficulty,
            'skills' => $skills,
            'count' => $count
        ]);

        // Calculate how many from DB vs LLM
        $dbCount = (int) ceil($count * 0.8); // 80% from database
        $llmCount = $count - $dbCount; // 20% from LLM

        $questions = [];

        // Step 1: Try to get questions from database
        $dbQuestions = $this->getQuestionsFromDatabase($userId, $role, $difficulty, $skills, $dbCount);
        $questions = array_merge($questions, $dbQuestions);

        Log::info("Retrieved {count} questions from database", ['count' => count($dbQuestions)]);

        // Step 2: If not enough, generate with LLM
        $needed = $count - count($questions);
        if ($needed > 0) {
            Log::info("Need {needed} more questions, calling LLM", ['needed' => $needed]);
            $llmQuestions = $this->generateQuestionsWithLLM($userId, $role, $difficulty, $skills, $needed);
            
            // Cache LLM questions in database
            foreach ($llmQuestions as $llmQuestion) {
                $cached = $this->cacheQuestion($llmQuestion, $skills);
                if ($cached) {
                    $questions[] = $this->formatQuestion($cached);
                }
            }
        }

        // Step 3: Shuffle for randomness
        shuffle($questions);

        Log::info("Returning {count} total questions", ['count' => count($questions)]);

        return array_slice($questions, 0, $count);
    }

    /**
     * Get questions from database
     */
    private function getQuestionsFromDatabase(
        int $userId,
        string $role,
        string $difficulty,
        array $skills,
        int $count
    ): array {
        // Determine categories based on skills
        $categories = $this->inferCategoriesFromSkills($skills);

        // Build query
        $query = QuestionBank::query()
            ->byDifficulty($difficulty)
            ->notSeenByUser($userId);

        // If we have categories, prioritize them
        if (!empty($categories)) {
            $query->whereIn('category', $categories);
        }

        // If we have skills, try to match tags
        if (!empty($skills)) {
            $query->matchingTags($skills);
        }

        // Get random questions
        $dbQuestions = $query->inRandomOrder()
            ->limit($count)
            ->get();

        // Format for frontend
        return $dbQuestions->map(function($q) {
            return $this->formatQuestion($q);
        })->toArray();
    }

    /**
     * Generate questions with LLM
     */
    private function generateQuestionsWithLLM(
        int $userId,
        string $role,
        string $difficulty,
        array $skills,
        int $count
    ): array {
        try {
            $mlApiUrl = env('ML_API_URL', 'http://127.0.0.1:5001');
            
            // Get questions user has already seen
            $seenQuestionTitles = UserQuestionHistory::where('user_id', $userId)
                ->join('question_bank', 'user_question_history.question_id', '=', 'question_bank.id')
                ->pluck('question_bank.title')
                ->toArray();

            $response = Http::timeout(30)->post("{$mlApiUrl}/api/questions/retrieve", [
                'role' => $role,
                'difficulty' => $difficulty,
                'programming_language' => 'javascript',
                'count' => $count,
                'missing_skills' => [],
                'matched_skills' => $skills,
                'exclude_titles' => $seenQuestionTitles // Pass titles to avoid duplicates
            ]);

            if ($response->successful()) {
                $data = $response->json();
                return $data['questions'] ?? [];
            }

            Log::warning('LLM question generation failed', [
                'status' => $response->status(),
                'body' => $response->body()
            ]);

            return [];

        } catch (\Exception $e) {
            Log::error('Error generating questions with LLM: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Cache LLM-generated question in database
     */
    private function cacheQuestion(array $questionData, array $skills): ?QuestionBank
    {
        try {
            // Check if question already exists (by title)
            $existing = QuestionBank::where('title', $questionData['title'])->first();
            if ($existing) {
                Log::info("Question already cached: {$questionData['title']}");
                return $existing;
            }

            // Create new question
            $question = QuestionBank::create([
                'title' => $questionData['title'],
                'description' => $questionData['description'] ?? '',
                'category' => $questionData['category'] ?? 'algorithms',
                'difficulty' => $questionData['difficulty'] ?? 'medium',
                'examples' => $questionData['examples'] ?? [],
                'test_cases' => $questionData['test_cases'] ?? [],
                'constraints' => $questionData['constraints'] ?? [],
                'hints' => $questionData['hints'] ?? [],
                'function_signature' => $questionData['function_signature'] ?? '',
                'time_complexity' => $questionData['time_complexity'] ?? 'O(n)',
                'space_complexity' => $questionData['space_complexity'] ?? 'O(1)',
                'tags' => array_map('strtolower', $skills),
                'source' => 'llm',
            ]);

            Log::info("Cached new question: {$question->title} (ID: {$question->id})");

            return $question;

        } catch (\Exception $e) {
            Log::error('Error caching question: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Mark question as seen by user
     */
    public function markQuestionAsSeen(int $userId, int $questionId, ?int $sessionId = null): void
    {
        try {
            UserQuestionHistory::updateOrCreate(
                [
                    'user_id' => $userId,
                    'question_id' => $questionId,
                ],
                [
                    'session_id' => $sessionId,
                    'completed' => false,
                ]
            );

            // Increment usage count
            $question = QuestionBank::find($questionId);
            if ($question) {
                $question->incrementUsage();
            }

        } catch (\Exception $e) {
            Log::error('Error marking question as seen: ' . $e->getMessage());
        }
    }

    /**
     * Update question completion
     */
    public function updateQuestionCompletion(
        int $userId,
        int $questionId,
        int $score,
        int $timeSpent
    ): void {
        try {
            $history = UserQuestionHistory::where('user_id', $userId)
                ->where('question_id', $questionId)
                ->first();

            if ($history) {
                $history->update([
                    'completed' => true,
                    'score' => $score,
                    'time_spent' => $timeSpent,
                ]);

                // Update question statistics
                $question = QuestionBank::find($questionId);
                if ($question) {
                    $question->updateStats($score, $timeSpent);
                }
            }

        } catch (\Exception $e) {
            Log::error('Error updating question completion: ' . $e->getMessage());
        }
    }

    /**
     * Format question for frontend
     */
    private function formatQuestion($question): array
    {
        if ($question instanceof QuestionBank) {
            return [
                'id' => $question->id,
                'title' => $question->title,
                'description' => $question->description,
                'question' => $question->description, // Alias
                'category' => $question->category,
                'difficulty' => $question->difficulty,
                'examples' => $question->examples ?? [],
                'test_cases' => $question->test_cases ?? [],
                'constraints' => $question->constraints ?? [],
                'hints' => $question->hints ?? [],
                'function_signature' => $question->function_signature,
                'time_complexity' => $question->time_complexity,
                'space_complexity' => $question->space_complexity,
                'starterCode' => $this->generateStarterCode($question->function_signature),
            ];
        }

        return $question;
    }

    /**
     * Generate starter code for different languages
     */
    private function generateStarterCode(?string $signature): array
    {
        return [
            'javascript' => "function solution(param) {\n  // Your code here\n  \n}\n",
            'python' => "def solution(param):\n    # Your code here\n    pass\n",
            'java' => "class Solution {\n    public void solution() {\n        // Your code here\n    }\n}\n",
        ];
    }

    /**
     * Infer categories from skills
     */
    private function inferCategoriesFromSkills(array $skills): array
    {
        $categoryMap = [
            'arrays' => ['array', 'list', 'vector'],
            'strings' => ['string', 'text', 'char'],
            'linked lists' => ['linked', 'list', 'node'],
            'trees' => ['tree', 'binary', 'bst'],
            'graphs' => ['graph', 'node', 'edge'],
            'dynamic programming' => ['dp', 'dynamic', 'memoization'],
            'sorting' => ['sort', 'order'],
            'searching' => ['search', 'find', 'binary search'],
            'hash tables' => ['hash', 'map', 'dictionary'],
            'stacks' => ['stack', 'lifo'],
            'queues' => ['queue', 'fifo'],
        ];

        $categories = [];
        $skillsLower = array_map('strtolower', $skills);

        foreach ($categoryMap as $category => $keywords) {
            foreach ($keywords as $keyword) {
                foreach ($skillsLower as $skill) {
                    if (str_contains($skill, $keyword)) {
                        $categories[] = $category;
                        break 2;
                    }
                }
            }
        }

        return array_unique($categories);
    }

    /**
     *
