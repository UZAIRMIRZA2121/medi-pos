<?php

namespace App\Services\License\Checks;

use App\Services\License\LicenseException;
use App\Services\License\LicenseManager;
use App\Services\License\LicenseState;
use App\Services\License\LicenseStatus;
use Illuminate\Support\Carbon;

/**
 * Shift close check: reads the HMAC-protected state directly and compares
 * the clock with the last time this machine was seen.
 */
final class ShiftSeal
{
    public static function verify()
    {
        $manager = app(LicenseManager::class);
        if (!$manager->enforced()) {
            return;
        }
        $keys = $manager->runtimeKeys();
        if (!$keys) {
            throw new LicenseException(LicenseStatus::MISSING);
        }
        $state = new LicenseState($manager->statePath(), $keys[0]);
        $lastSeen = (int) $state->get('last_seen', 0);
        if ($lastSeen > 0 && Carbon::now()->getTimestamp() + LicenseManager::CLOCK_TOLERANCE < $lastSeen) {
            throw new LicenseException(LicenseStatus::CLOCK_ROLLBACK);
        }
        $code = $manager->status()->code;
        if ($code !== LicenseStatus::OK) {
            throw new LicenseException($code);
        }
    }
}
