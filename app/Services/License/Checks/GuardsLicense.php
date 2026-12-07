<?php

namespace App\Services\License\Checks;

/**
 * Controller trait: resolves the license gate closure that
 * LicenseServiceProvider binds. If the provider is removed the binding is
 * missing and the call fails instead of passing.
 */
trait GuardsLicense
{
    protected function guardLicense()
    {
        $gate = app('license.gate');
        $gate();
    }
}
