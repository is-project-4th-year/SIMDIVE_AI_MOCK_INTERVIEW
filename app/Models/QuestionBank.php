<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuestionBank extends Model
{
    use HasFactory;

    protected $table = 'question_bank';

    protected $fillable = [
        'title',
        'description',
        'category',
        'difficulty',
        'examples',
        'test_cases',
        'constraints',
        'hints',
        'function_signature',
        'time_complexity',
        'space_complexity',
        'tags',
        'source',
        'usage_count',
        'avg_success_rate',
        'avg_completion_time',
    ];

    protected $casts = [
        'examples' => 'array',
        'test_cases' => 'array',
        'constraints' => 'array',
        'hints' => 'array',
        'tags' => 'array',
        'usage_count' => 'integer',
        'avg_success_rate' => 'float',
        'avg_completion_time' => 'integer',
    ];

    /**
     * Get users who have seen this question
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'user_question_history')
            ->withPivot('completed', 'score', 'time_spent', 'session_id')
            ->withTimestamps();
    }

    /**
     * Get question history
     */
    public function history()
    {
        return $this->hasMany(UserQuestionHistory::class, 'question_id');
    }

    /**
     * Increment usage count
     */
    public function incrementUsage()
    {
        $this->increment('usage_count');
    }

    /**
     * Update statistics
     */
    public function updateStats($score, $timeSpent)
    {
        $history = $this->history()->whereNotNull('score')->get();
        
        if ($history->count() > 0) {
            $this->avg_success_rate = $history->avg('score');
            $this->avg_completion_time = $history->avg('time_spent');
            $this->save();
        }
    }

    /**
     * Scope: Get questions by category
     */
    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope: Get questions by difficulty
     */
    public function scopeByDifficulty($query, $difficulty)
    {
        return $query->where('difficulty', $difficulty);
    }

    /**
     * Scope: Exclude questions user has seen
     */
    public function scopeNotSeenByUser($query, $userId)
    {
        return $query->whereNotIn('id', function($subQuery) use ($userId) {
            $subQuery->select('question_id')
                ->from('user_question_history')
                ->where('user_id', $userId);
        });
    }

    /**
     * Scope: Match tags (skills)
     */
    public function scopeMatchingTags($query, array $tags)
    {
        if (empty($tags)) {
            return $query;
        }

        return $query->where(function($q) use ($tags) {
            foreach ($tags as $tag) {
                $q->orWhereJsonContains('tags', strtolower($tag));
            }
        });
    }
}
