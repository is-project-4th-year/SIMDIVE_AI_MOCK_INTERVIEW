<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Session extends Model
{
    use HasFactory;

    protected $table = 'interview_sessions';

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'type',
        'difficulty',
        'programming_language',
        'status',
        'started_at',
        'completed_at',
        'duration_minutes',
        'time_limit_minutes',
        'problem_statement',
        'user_code',
        'ai_generated_solution',
        'test_cases',
        'user_test_results',
        'score',
        'similarity_score',
        'maintainability_index',
        'feedback_category',
        'ai_feedback',
        'code_quality_metrics',
        'overall_evaluation_score',
        'skill_performance',
        'feedback',
        'performance_metrics',
        'session_config',
        'notes',
        'is_practice',
        'answers',
        'questions',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'score' => 'integer',
        'similarity_score' => 'decimal:2',
        'maintainability_index' => 'decimal:2',
        'overall_evaluation_score' => 'decimal:2',
        'duration_minutes' => 'integer',
        'time_limit_minutes' => 'integer',
        'is_practice' => 'boolean',
        'test_cases' => 'array',
        'user_test_results' => 'array',
        'feedback' => 'array',
        'code_quality_metrics' => 'array',
        'skill_performance' => 'array',
        'performance_metrics' => 'array',
        'session_config' => 'array',
        'answers' => 'array',
        'questions' => 'array',
    ];

    // Status constants
    const STATUS_SCHEDULED = 'scheduled';
    const STATUS_ACTIVE = 'active';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_DRAFT = 'draft';
    const STATUS_ABANDONED = 'abandoned';

    // Difficulty constants
    const DIFFICULTY_EASY = 'easy';
    const DIFFICULTY_MEDIUM = 'medium';
    const DIFFICULTY_HARD = 'hard';

    /**
     * Get the user that owns the session.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the status badge color for Bootstrap.
     */
    public function getStatusBadgeClass(): string
    {
        return match($this->status) {
            self::STATUS_ACTIVE => 'bg-success',
            self::STATUS_COMPLETED => 'bg-primary',
            self::STATUS_SCHEDULED => 'bg-info',
            self::STATUS_CANCELLED => 'bg-danger',
            self::STATUS_DRAFT => 'bg-secondary',
            self::STATUS_ABANDONED => 'bg-warning',
            default => 'bg-light text-dark',
        };
    }

    /**
     * Get the difficulty badge color for Bootstrap.
     */
    public function getDifficultyBadgeClass(): string
    {
        return match($this->difficulty) {
            self::DIFFICULTY_EASY => 'bg-success',
            self::DIFFICULTY_MEDIUM => 'bg-warning',
            self::DIFFICULTY_HARD => 'bg-danger',
            default => 'bg-secondary',
        };
    }

    /**
     * Check if session is active.
     */
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Check if session is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /**
     * Scope for active sessions.
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope for completed sessions.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /**
     * Scope for sessions by status.
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope for sessions by difficulty.
     */
    public function scopeByDifficulty($query, $difficulty)
    {
        return $query->where('difficulty', $difficulty);
    }

    /**
     * Scope for sessions in date range.
     */
    public function scopeInDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }

    /**
     * Get average similarity score for user's sessions.
     */
    public static function getAverageSimilarity($userId)
    {
        return self::where('user_id', $userId)
            ->whereNotNull('similarity_score')
            ->avg('similarity_score');
    }

    /**
     * Get average maintainability index for user's sessions.
     */
    public static function getAverageMaintainability($userId)
    {
        return self::where('user_id', $userId)
            ->whereNotNull('maintainability_index')
            ->avg('maintainability_index');
    }

    /**
     * Get skill-based performance aggregation for user.
     */
    public static function getSkillPerformance($userId)
    {
        $sessions = self::where('user_id', $userId)
            ->whereNotNull('skill_performance')
            ->get();

        $skillStats = [];
        
        foreach ($sessions as $session) {
            if (!empty($session->skill_performance)) {
                foreach ($session->skill_performance as $skill => $metrics) {
                    if (!isset($skillStats[$skill])) {
                        $skillStats[$skill] = [
                            'similarity_scores' => [],
                            'maintainability_scores' => []
                        ];
                    }
                    
                    if (isset($metrics['similarity'])) {
                        $skillStats[$skill]['similarity_scores'][] = $metrics['similarity'];
                    }
                    if (isset($metrics['maintainability'])) {
                        $skillStats[$skill]['maintainability_scores'][] = $metrics['maintainability'];
                    }
                }
            }
        }

        // Calculate averages
        $result = [];
        foreach ($skillStats as $skill => $data) {
            $result[$skill] = [
                'avg_similarity' => !empty($data['similarity_scores']) 
                    ? round(array_sum($data['similarity_scores']) / count($data['similarity_scores']), 2)
                    : 0,
                'avg_maintainability' => !empty($data['maintainability_scores'])
                    ? round(array_sum($data['maintainability_scores']) / count($data['maintainability_scores']), 2)
                    : 0,
                'count' => max(count($data['similarity_scores']), count($data['maintainability_scores']))
            ];
        }

        return $result;
    }

    /**
     * Get progress over time for user.
     */
    public static function getProgressOverTime($userId, $limit = 10)
    {
        return self::where('user_id', $userId)
            ->whereNotNull('similarity_score')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get(['created_at', 'similarity_score', 'maintainability_index', 'overall_evaluation_score'])
            ->reverse()
            ->values();
    }

    /**
     * Get feedback category distribution for user.
     */
    public static function getFeedbackCategoryDistribution($userId)
    {
        return self::where('user_id', $userId)
            ->whereNotNull('feedback_category')
            ->selectRaw('feedback_category, COUNT(*) as count')
            ->groupBy('feedback_category')
            ->pluck('count', 'feedback_category')
            ->toArray();
    }
}
