<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class AdminLoginController extends Controller
{
    /**
     * Display the admin login view.
     */
    public function create(): View
    {
        return view('auth.admin-login');
    }

    /**
     * Handle an incoming admin authentication request.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = \App\Models\User::where('email', $request->email)->first();

        if (!$user || !\Illuminate\Support\Facades\Hash::check($request->password, $user->password)) {
            return back()->withErrors([
                'email' => 'Invalid credentials.',
            ])->withInput();
        }

        // Check if user is admin
        if (!$user->isAdmin()) {
            return back()->withErrors([
                'email' => 'Access denied. Admin privileges required.',
            ])->withInput();
        }

        // Check if email is verified
        if (!$user->email_verified_at) {
            return back()->withErrors([
                'email' => 'Please verify your email before logging in.'
            ])->withInput();
        }

        // Check if user has 2FA enabled (required for all users including admins)
        if (!$user->two_factor_secret) {
            return back()->withErrors([
                'email' => 'Please set up two-factor authentication before logging in.'
            ])->withInput();
        }

        Auth::login($user);
        $request->session()->regenerate();

        // Update last login time
        $user->updateLastLogin();

        // Redirect to email verification page for unverified users
        if (!$user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        return redirect()->route('admin.dashboard');
    }
}
