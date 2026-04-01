<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckUserSuspended
{
    /**
     * Handle an incoming request.
     * Check if the authenticated user is suspended (is_active = false)
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        // Check if user is suspended
        if ($user && !($user->is_active ?? true)) {
            // Log the user out
            Auth::logout();
            
            // Invalidate session
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // Return appropriate response based on request type
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Your account has been suspended. Please contact support for assistance.'
                ], 403);
            }

            // Redirect to login with error message
            return redirect()->route('login')
                ->with('error', 'Your account has been suspended. Please contact support for assistance.');
        }

        return $next($request);
    }
}
