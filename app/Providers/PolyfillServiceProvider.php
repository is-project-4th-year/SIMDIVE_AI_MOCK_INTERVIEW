<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class PolyfillServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Register polyfills for missing functions
        if (!function_exists('mb_split')) {
            if (!function_exists('mb_split')) {
                function mb_split($pattern, $string, $limit = -1)
                {
                    return preg_split($pattern, $string, $limit);
                }
            }
        }
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
