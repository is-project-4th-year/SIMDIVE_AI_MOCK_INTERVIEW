<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        // Update last login time
        $user = Auth::user();
        $user->updateLastLogin();

        // Check if email is verified
        if (!$user->email_verified_at) {
            Auth::logout();
            return redirect()->route('login')->withErrors([
                'email' => 'Please verify your email before logging in.'
            ]);
        }

        // Check if user has 2FA enabled (required for all users)
        if (!$user->two_factor_secret) {
            Auth::logout();
            return redirect()->route('login')->withErrors([
                'email' => 'Please set up two-factor authentication before logging in.'
            ]);
        }

        // Redirect based on user role
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        // Normal users go to public dashboard
        return redirect(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
