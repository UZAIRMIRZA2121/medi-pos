<?php

namespace App\Providers;

use App\Http\Middleware\EnsureLicensed;
use App\Services\License\LicenseException;
use App\Services\License\LicenseManager;
use App\Services\License\MachineId;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class LicenseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (!$this->app->bound(MachineId::class)) {
            $this->app->singleton(MachineId::class);
        }
        $this->app->singleton(LicenseManager::class, function ($app) {
            return new LicenseManager($app->make(MachineId::class));
        });
        $this->app->bind('license.gate', function ($app) {
            return function () use ($app) {
                $app->make(LicenseManager::class)->assertValid();
            };
        });
    }

    public function boot(): void
    {
        $router = $this->app['router'];
        $router->pushMiddlewareToGroup('web', EnsureLicensed::class);
        $router->pushMiddlewareToGroup('api', EnsureLicensed::class);

        Gate::define('license.active', function ($user = null) {
            return app(LicenseManager::class)->valid();
        });

        View::composer(['layouts.app', 'sales.invoice_pdf'], function ($view) {
            $view->with('licenseWatermark', app(LicenseManager::class)->watermark());
        });

        if ($this->app->runningInConsole()) {
            $this->commands([
                \App\Console\Commands\LicenseCommand::class,
                \App\Console\Commands\LicenseRevokeCommand::class,
            ]);
        } else {
            // Boot check: evaluate the license (including the integrity
            // hashes) once per web request, before routing.
            $this->app->booted(function () {
                app(LicenseManager::class)->status();
            });
        }

        // Independent of the middleware: refuse any matched route other than
        // activation while the license is not valid.
        Event::listen(RouteMatched::class, function (RouteMatched $event) {
            $manager = app(LicenseManager::class);
            if (!$manager->enforced()) {
                return;
            }
            $name = (string) $event->route->getName();
            if (strpos($name, 'license.') === 0 || $event->route->uri() === 'up') {
                return;
            }
            $status = $manager->status();
            if (!$status->ok()) {
                throw new LicenseException($status->code);
            }
        });
    }
}
