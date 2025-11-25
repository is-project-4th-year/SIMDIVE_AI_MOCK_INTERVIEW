<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserQuestionHistory extends Model
{
    use HasFactory;

    protected $table = 'user_question_history';

    protected $fillable = [
        'user_id',
        'question_id',
        'session_id',
        'completed',
        'score',
        'time_spent',
        'skills_assessed',
        'skill_scores',
        'category',
        'confidence_level',
        'feedback',
    ];

    protected $casts = [
        'completed' => 'boolean',
        'score' => 'integer',
        'time_spent' => 'integer',
        'skills_assessed' => 'array',
        'skill_scores' => 'array',
    ];

    /**
     * Get the user
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the question
     */
    public function question()
    {
        return $this->belongsTo(QuestionBank::class, 'question_id');
    }

    /**
     * Get the session
     */
    public function session()
    {
        return $this->belongsTo(Session::class);
    }
}
