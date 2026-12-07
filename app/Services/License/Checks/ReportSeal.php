<?php

namespace App\Services\License\Checks;

use App\Services\License\LicenseCrypto;
use App\Services\License\LicenseException;
use App\Services\License\LicenseManager;
use App\Services\License\LicenseStatus;

/**
 * Reports check: proves the runtime key can be unwrapped on this machine
 * with an encrypt/decrypt round trip, then requires a valid status.
 */
final class ReportSeal
{
    public static function verify()
    {
        $manager = app(LicenseManager::class);
        if (!$manager->enforced()) {
            return true;
        }
        $keys = $manager->runtimeKeys();
        $probe = bin2hex(random_bytes(8));
        if (!$keys || LicenseCrypto::open(LicenseCrypto::seal($probe, $keys[0]), $keys[0]) !== $probe) {
            throw new LicenseException(LicenseStatus::MISSING);
        }
        $status = $manager->status();
        if ($status->code !== LicenseStatus::OK) {
            throw new LicenseException($status->code);
        }

        return true;
    }
}
