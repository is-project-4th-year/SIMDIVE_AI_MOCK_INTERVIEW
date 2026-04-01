<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class HybridAuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // First check if user is authenticated via Laravel session
        if (Auth::check()) {
            $user = Auth::user();

            // If user is admin, redirect to admin dashboard
            if ($user->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            // Regular user with session auth - redirect to React dashboard
            return redirect('/dashboard/');
        }

        // Check for API token authentication (React frontend)
        $token = $request->bearerToken();
        if ($token) {
            try {
                // Find user by token
                $user = \Laravel\Sanctum\PersonalAccessToken::findToken($token)?->tokenable;

                if ($user && $user instanceof \App\Models\User) {
                    // Log the hybrid auth success
                    Log::info('Hybrid auth successful for user: ' . $user->email);

                    // If user is admin, redirect to admin dashboard
                    if ($user->isAdmin()) {
                        return redirect()->route('admin.dashboard');
                    }

                    // Regular user with API token - redirect to React dashboard
                    return redirect('/dashboard/');
                }
            } catch (\Exception $e) {
                Log::warning('Hybrid auth token validation failed: ' . $e->getMessage());
            }
        }

        // No valid authentication found - redirect to login
        return redirect()->route('login');
    }
}
