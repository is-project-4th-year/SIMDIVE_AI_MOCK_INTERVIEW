<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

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
