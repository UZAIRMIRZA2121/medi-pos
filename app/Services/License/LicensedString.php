<?php

namespace App\Services\License;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;

/**
 * Eloquent cast for settings protected by the license runtime key.
 */
class LicensedString implements CastsAttributes
{
    public function get($model, $key, $value, $attributes)
    {
        return SettingsVault::decrypt($value);
    }

    public function set($model, $key, $value, $attributes)
    {
        return SettingsVault::encrypt($value);
    }
}
