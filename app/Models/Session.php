<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Session extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'duration_minutes',
        'status',
        'scheduled_at',
        'completed_at',
        'difficulty',
        'language',
        'score',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'completed_at' => 'datetime',
        'score' => 'decimal:2',
        'duration_minutes' => 'integer',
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
}
