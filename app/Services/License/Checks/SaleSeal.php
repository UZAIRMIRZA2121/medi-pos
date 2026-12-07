<?php

namespace App\Services\License\Checks;

use App\Services\License\LicenseCrypto;
use App\Services\License\LicenseException;
use App\Services\License\LicenseManager;
use App\Services\License\LicenseStatus;
use App\Services\License\PublicKey;

/**
 * Sale save check: re-reads and verifies the license file itself instead of
 * trusting the cached status, then also requires the full status to be OK.
 */
final class SaleSeal
{
    public static function verify()
    {
        $manager = app(LicenseManager::class);
        if (!$manager->enforced()) {
            return;
        }
        $raw = @file_get_contents($manager->licensePath());
        $decoded = LicenseCrypto::decodeLicense($raw === false ? '' : $raw, PublicKey::bytes());
        $payload = $decoded[1];
        if ($decoded[0] !== 'ok') {
            throw new LicenseException($decoded[0] === 'bad_signature' ? LicenseStatus::BAD_SIGNATURE : LicenseStatus::MISSING);
        }
        $here = LicenseCrypto::normalizeMachineId($manager->machineId());
        if (LicenseCrypto::normalizeMachineId($payload['machine_id']) !== $here
            || LicenseCrypto::unwrapKey($payload['runtime_key'], $here) === null) {
            throw new LicenseException(LicenseStatus::WRONG_MACHINE);
        }
        if (!empty($payload['expires_at']) && strtotime($payload['expires_at']) < now()->getTimestamp()) {
            throw new LicenseException(LicenseStatus::EXPIRED);
        }
        $manager->assertValid();
    }
}
