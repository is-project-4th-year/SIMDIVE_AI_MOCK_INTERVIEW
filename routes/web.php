<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Services\Judge0Service;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

// Test Judge0 connection
Route::get('/test-judge0', function () {
    try {
        $judge0 = new Judge0Service();
        $languages = $judge0->getLanguages();
        
        return response()->json([
            'status' => 'SUCCESS',
            'message' => 'Connected to Judge0!',
            'languages_count' => count($languages),
            'sample_languages' => array_slice($languages, 0, 5)
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'ERROR',
            'message' => $e->getMessage()
        ], 500);
    }
});

Route::get('/dashboard', function () {
    // Redirect based on user role
    if (auth()->check() && auth()->user()->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }
    // Normal users get the React dashboard
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Test route to check admin status
Route::get('/test-admin', function () {
    if (!auth()->check()) {
        return 'Not logged in';
    }
    
    $user = auth()->user();
    return [
        'user_id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'is_admin' => $user->is_admin,
        'isAdmin_method' => $user->isAdmin(),
        'should_redirect' => $user->isAdmin() ? 'YES - to admin dashboard' : 'NO - stay on regular dashboard'
    ];
})->middleware(['auth']);

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Admin login route (separate from regular login)
Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [App\Http\Controllers\Auth\AdminLoginController::class, 'create'])->name('admin.login');
    Route::post('/admin/login', [App\Http\Controllers\Auth\AdminLoginController::class, 'store'])->name('admin.login.store');
});
// Temporary: Add API auth routes to web.php for frontend connectivity
Route::prefix('api')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('/register', [App\Http\Controllers\AuthController::class, 'register']);
        Route::post('/login', [App\Http\Controllers\AuthController::class, 'login']);
        Route::post('/verify-email', [App\Http\Controllers\AuthController::class, 'verifyEmail']);
        Route::post('/resend-verification', [App\Http\Controllers\AuthController::class, 'resendVerification']);
    });
    // Add direct /api/login route for backward compatibility
    Route::post('/login', [App\Http\Controllers\AuthController::class, 'login']);
});

require __DIR__.'/auth.php';
require __DIR__.'/admin.php';
