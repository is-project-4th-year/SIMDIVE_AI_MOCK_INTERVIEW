<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'question_id',
        'title',
        'description',
        'difficulty',
        'category',
        'skills',
        'starter_code',
        'examples',
        'constraints',
        'test_cases',
        'solutions',
    ];

    protected $casts = [
        'skills' => 'array',
        'starter_code' => 'array',
        'examples' => 'array',
        'constraints' => 'array',
        'test_cases' => 'array',
        'solutions' => 'array',
    ];

    /**
     * Get the user that owns the question.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Generate a unique question ID for a user.
     */
    public static function generateQuestionId(int $userId): string
    {
        return "user_{$userId}_q_" . time() . "_" . rand(1000, 9999);
    }
}
