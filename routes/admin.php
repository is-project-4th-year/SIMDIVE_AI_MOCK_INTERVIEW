<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminUserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {

    // Admin Dashboard
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::get('/user', [AuthController::class, 'user']); // This line is critical
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::post('/complete-onboarding', [AuthController::class, 'completeOnboarding']);
        Route::post('/track-dashboard-visit', [AuthController::class, 'trackDashboardVisit']);
    });
});

    // User Management
    Route::get('/users', [AdminUserController::class, 'index'])->name('users');
    Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
    Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
    Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.role');
    Route::patch('/users/{user}/verify', [AdminUserController::class, 'toggleVerification'])->name('users.verify');
    Route::patch('/users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('users.toggle-status');

    // Session Management
    Route::get('/sessions', [AdminDashboardController::class, 'sessions'])->name('sessions');
    Route::get('/sessions/{session}', [AdminDashboardController::class, 'showSession'])->name('sessions.show');
    Route::patch('/sessions/{session}/reset', [AdminDashboardController::class, 'resetSession'])->name('sessions.reset');
    Route::delete('/sessions/{session}', [AdminDashboardController::class, 'deleteSession'])->name('sessions.delete');

    // Analytics
    Route::get('/analytics', [AdminDashboardController::class, 'analytics'])->name('analytics');
    
    // ML Performance
    Route::get('/ml-performance', [AdminDashboardController::class, 'mlPerformance'])->name('ml-performance');

    // Settings
    Route::get('/settings', [AdminDashboardController::class, 'settings'])->name('settings');

    // Real-time data API
    Route::get('/api/realtime-data', [AdminDashboardController::class, 'realtimeData'])->name('api.realtime');
});
