<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Carbon\Carbon;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            // Redirect based on user role
            if ($request->user()->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }
            return redirect()->intended(route('dashboard', absolute: false));
        }

        if ($request->user()->markEmailAsVerified()) {
            // Also update your custom field
            $request->user()->update([
                'email_verified_at' => Carbon::now(),
                'email_verification_token' => null,
                'two_factor_expires_at' => null,
            ]);

            event(new Verified($request->user()));
        }

        // Redirect based on user role after verification
        if ($request->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }
        return redirect()->intended(route('dashboard', absolute: false));
    }
}