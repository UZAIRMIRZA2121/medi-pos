<?php

namespace App\Http\Middleware;

use App\Services\License\LicenseException;
use App\Services\License\LicenseManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends every web request to the activation page (and every /api/* request
 * to a 403 JSON response) while the license is missing or invalid.
 */
class EnsureLicensed
{
    public function handle(Request $request, Closure $next): Response
    {
        $manager = app(LicenseManager::class);
        if (!$manager->enforced() || $this->exempt($request)) {
            return $next($request);
        }

        $status = $manager->status();
        if (!$status->ok()) {
            return (new LicenseException($status->code))->render($request);
        }

        $response = $next($request);

        // Re-validate online after the response, when due. Never blocks offline use.
        app()->terminating(function () use ($manager) {
            $manager->checkOnline(false);
        });

        return $response;
    }

    private function exempt(Request $request)
    {
        return $request->routeIs('license.*') || $request->is('up');
    }
}
