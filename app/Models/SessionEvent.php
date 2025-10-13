<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionEvent extends Model
{
    protected $fillable = [
        'user_id',
        'interview_session_id',
        'event_type',
        'data',
    ];

    protected $casts = [
        'data' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function interviewSession()
    {
        return $this->belongsTo(InterviewSession::class);
    }
}
