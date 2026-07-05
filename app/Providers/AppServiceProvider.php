<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Rate limiter for general Web APIs (e.g. AJAX requests)
        RateLimiter::for('web_api', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        // Rate limiter for POS Sync operations (stricter limit to prevent database locking)
        RateLimiter::for('sync_api', function (Request $request) {
            // Allows 15 sync operations per minute per IP
            return Limit::perMinute(15)->by($request->ip());
        });
        
        // Rate limiter for Authentication attempts (Login/Register/OTP)
        RateLimiter::for('auth_api', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });
    }
}
