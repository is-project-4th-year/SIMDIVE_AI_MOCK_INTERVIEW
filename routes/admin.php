<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'web.admin'])->prefix('admin')->name('admin.')->group(function () {
    // Admin Dashboard
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    
    // User Management
    Route::get('/users', [AdminDashboardController::class, 'users'])->name('users');
    
    // Session Management
    Route::get('/sessions', [AdminDashboardController::class, 'sessions'])->name('sessions');
    
    // Analytics
    Route::get('/analytics', [AdminDashboardController::class, 'analytics'])->name('analytics');
    
    // Real-time data API
    Route::get('/api/realtime-data', [AdminDashboardController::class, 'realtimeData'])->name('api.realtime');
});