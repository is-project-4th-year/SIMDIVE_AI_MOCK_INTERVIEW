<?php

use Illuminate\Support\Facades\Route;
use App\Models\User;

Route::get('/test-admin-data', function () {
    $stats = [
        'totalUsers' => User::count(),
        'totalSessions' => \App\Models\InterviewSession::count(),
        'activeSessions' => \App\Models\InterviewSession::where('status', 'active')->count(),
        'completedSessions' => \App\Models\InterviewSession::where('status', 'completed')->count(),
    ];
    
    return response()->json([
        'message' => 'Admin data test',
        'stats' => $stats,
        'users' => User::all(['id', 'name', 'email', 'is_admin', 'created_at'])
    ]);
});