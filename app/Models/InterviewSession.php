<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class InterviewSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'type',
        'difficulty',
        'programming_language',
        'status',
        'started_at',
        'completed_at',
        'duration_minutes',
        'time_limit_minutes',
        'problem_statement',
        'job_description',
        'company_name',
        'position_title',
        'generate_from_profile',
        'user_code',
        'ai_generated_solution',
        'test_cases',
        'user_test_results',
        'score',
        'feedback',
        'performance_metrics',
        'session_config',
        'notes',
        'is_practice',
        'questions',
        'answers',
        'results',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'test_cases' => 'array',
        'user_test_results' => 'array',
        'feedback' => 'array',
        'performance_metrics' => 'array',
        'session_config' => 'array',
        'is_practice' => 'boolean',
        'questions' => 'array',
        'answers' => 'array',
        'results' => 'array',
    ];

    /**
     * Relationship with User
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope for active sessions
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope for completed sessions
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope for user's sessions
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Get formatted duration
     */
    public function getFormattedDurationAttribute()
    {
        if (!$this->duration_minutes) {
            return 'Not completed';
        }
        
        $hours = floor($this->duration_minutes / 60);
        $minutes = $this->duration_minutes % 60;
        
        if ($hours > 0) {
            return "{$hours}h {$minutes}m";
        }
        
        return "{$minutes}m";
    }

    /**
     * Get session progress percentage
     */
    public function getProgressPercentageAttribute()
    {
        if ($this->status === 'completed') {
            return 100;
        }
        
        if ($this->status === 'active' && $this->started_at) {
            $elapsed = now()->diffInMinutes($this->started_at);
            $progress = ($elapsed / $this->time_limit_minutes) * 100;
            return min(100, $progress);
        }
        
        return 0;
    }

    /**
     * Check if session is expired
     */
    public function getIsExpiredAttribute()
    {
        if ($this->status !== 'active' || !$this->started_at) {
            return false;
        }
        
        $elapsed = now()->diffInMinutes($this->started_at);
        return $elapsed > $this->time_limit_minutes;
    }

    /**
     * Start the interview session
     */
    public function start()
    {
        $this->update([
            'status' => 'active',
            'started_at' => now(),
        ]);
    }

    /**
     * Complete the interview session
     */
    public function complete($score = null, $feedback = null)
    {
        $duration = null;
        if ($this->started_at) {
            // Calculate duration in minutes, ensure it's positive and integer
            $duration = max(0, (int) now()->diffInMinutes($this->started_at));
        }

        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
            'duration_minutes' => $duration,
            'score' => $score,
            'feedback' => $feedback,
        ]);
    }

    /**
     * Pause the interview session
     */
    public function pause()
    {
        $this->update(['status' => 'paused']);
    }

    /**
     * Resume the interview session
     */
    public function resume()
    {
        $this->update(['status' => 'active']);
    }

    /**
     * Abandon the interview session
     */
    public function abandon()
    {
        $this->update([
            'status' => 'abandoned',
            'completed_at' => now(),
        ]);
    }

    /**
     * Update user's code
     */
    public function updateCode($code)
    {
        $this->update(['user_code' => $code]);
    }

    /**
     * Add test results
     */
    public function addTestResults($results)
    {
        $this->update(['user_test_results' => $results]);
    }

    /**
     * Get difficulty color for UI
     */
    public function getDifficultyColorAttribute()
    {
        return match($this->difficulty) {
            'easy' => 'green',
            'medium' => 'yellow',
            'hard' => 'red',
            default => 'gray'
        };
    }

    /**
     * Get status color for UI
     */
    public function getStatusColorAttribute()
    {
        return match($this->status) {
            'draft' => 'gray',
            'active' => 'blue',
            'paused' => 'yellow',
            'completed' => 'green',
            'abandoned' => 'red',
            default => 'gray'
        };
    }
}