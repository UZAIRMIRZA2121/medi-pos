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
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // License gate on every web and API request (also added by LicenseServiceProvider).
        $middleware->web(append: [\App\Http\Middleware\EnsureLicensed::class]);
        $middleware->api(append: [\App\Http\Middleware\EnsureLicensed::class]);

        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'subscription.active' => \App\Http\Middleware\CheckActiveSubscription::class,
            'privilege' => \App\Http\Middleware\CheckPrivilege::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
