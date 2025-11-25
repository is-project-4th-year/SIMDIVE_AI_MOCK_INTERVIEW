<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAttemptedQuestion extends Model
{
    use HasFactory;

    protected $table = 'user_attempted_questions';

    protected $fillable = [
        'user_id',
        'question_id',
        'question_title',
        'category',
        'difficulty',
        'question_description',
        'user_code',
        'language',
        'execution_result',
        'time_spent_seconds',
        'attempts',
        'solved',
        'score',
        'test_results',
    ];

    protected $casts = [
        'execution_result' => 'array',
        'test_results' => 'array',
        'solved' => 'boolean',
        'time_spent_seconds' => 'integer',
        'attempts' => 'integer',
        'score' => 'integer',
    ];

    /**
     * Get the user that owns this attempted question.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if user has already attempted this question
     */
    public static function hasAttempted(int $userId, string $questionId): bool
    {
        return self::where('user_id', $userId)
            ->where('question_id', $questionId)
            ->exists();
    }

    /**
     * Get all attempted question IDs for a user
     */
    public static function getAttemptedQuestionIds(int $userId): array
    {
        return self::where('user_id', $userId)
            ->pluck('question_id')
            ->toArray();
    }

    /**
     * Record a new question attempt
     */
    public static function recordAttempt(
        int $userId,
        string $questionId,
        string $questionTitle,
        string $userCode,
        string $language,
        ?array $executionResult = null,
        int $timeSpent = 0,
        bool $solved = false,
        int $score = 0,
        ?array $testResults = null,
        ?string $category = null,
        ?string $difficulty = null,
        ?string $description = null
    ): self {
        $existing = self::where('user_id', $userId)
            ->where('question_id', $questionId)
            ->first();

        if ($existing) {
            // Update existing attempt
            $existing->update([
                'user_code' => $userCode,
                'language' => $language,
                'execution_result' => $executionResult,
                'time_spent_seconds' => $existing->time_spent_seconds + $timeSpent,
                'attempts' => $existing->attempts + 1,
                'solved' => $solved,
                'score' => max($existing->score, $score),
                'test_results' => $testResults,
            ]);
            return $existing;
        }

        // Create new attempt
        return self::create([
            'user_id' => $userId,
            'question_id' => $questionId,
            'question_title' => $questionTitle,
            'category' => $category,
            'difficulty' => $difficulty,
            'question_description' => $description,
            'user_code' => $userCode,
            'language' => $language,
            'execution_result' => $executionResult,
            'time_spent_seconds' => $timeSpent,
            'attempts' => 1,
            'solved' => $solved,
            'score' => $score,
            'test_results' => $testResults,
        ]);
    }

    /**
     * Get user's statistics
     */
    public static function getUserStats(int $userId): array
    {
        $attempts = self::where('user_id', $userId);

        return [
            'total_attempted' => (clone $attempts)->count(),
            'total_solved' => (clone $attempts)->where('solved', true)->count(),
            'total_attempts' => (clone $attempts)->sum('attempts'),
            'average_score' => (clone $attempts)->avg('score'),
            'total_time_spent' => (clone $attempts)->sum('time_spent_seconds'),
            'by_difficulty' => (clone $attempts)
                ->selectRaw('difficulty, COUNT(*) as count, SUM(CASE WHEN solved THEN 1 ELSE 0 END) as solved')
                ->groupBy('difficulty')
                ->get()
                ->keyBy('difficulty'),
            'by_category' => (clone $attempts)
                ->selectRaw('category, COUNT(*) as count, SUM(CASE WHEN solved THEN 1 ELSE 0 END) as solved')
                ->groupBy('category')
                ->get()
                ->keyBy('category'),
        ];
    }
}
