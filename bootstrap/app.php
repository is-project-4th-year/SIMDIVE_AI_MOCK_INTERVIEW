<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// Polyfill for mb_split if it doesn't exist (PHP < 7.4 or mbstring not loaded)
if (!function_exists('mb_split')) {
    function mb_split($pattern, $string, $limit = -1)
    {
        // mb_split uses POSIX regex patterns
        // Convert to preg_split compatible format
        
        // Check if pattern already has regex delimiters
        $firstChar = $pattern[0] ?? '';
        $hasDelimiters = in_array($firstChar, ['/', '#', '~', '%', '@', '!', '`']);
        
        if (!$hasDelimiters) {
            // Wrap with forward slashes
            $pattern = '/' . $pattern . '/';
        }
        
        // Use error suppression and fallback
        $result = @preg_split($pattern, $string, $limit);
        
        if ($result === false) {
            // If regex fails, try simple string split
            if ($limit === -1 || $limit <= 0) {
                return explode($pattern, $string);
            } else {
                return array_slice(explode($pattern, $string), 0, $limit);
            }
        }
        
        return $result;
    }
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,   
        ]);
        // Configure API middleware properly for Sanctum
        $middleware->api(prepend: [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        ]);
        // Exclude API routes from CSRF verification
        $middleware->validateCsrfTokens(except: [
            'api/*'
        ]);
        // Register admin middleware
        $middleware->alias([
            'admin' => \App\Http\Middleware\ApiAdminMiddleware::class,
            'web.admin' => \App\Http\Middleware\AdminMiddleware::class,
            'redirect.admin' => \App\Http\Middleware\RedirectAdminMiddleware::class,
            'check.suspended' => \App\Http\Middleware\CheckUserSuspended::class,
        ]);

        // Apply suspension check to authenticated routes
        $middleware->web(append: [
            \App\Http\Middleware\CheckUserSuspended::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
