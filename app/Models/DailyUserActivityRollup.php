<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyUserActivityRollup extends Model
{
    protected $fillable = [
        'date',
        'total_users',
        'active_users',
        'new_users',
        'total_sessions',
        'completed_onboarding_users',
    ];

    protected $casts = [
        'date' => 'date',
    ];
}
