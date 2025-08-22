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
            return redirect()->intended(route('login', absolute: false).'?verified=1');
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

        return redirect()->intended(route('login', absolute: false).'?verified=1');
    }
}