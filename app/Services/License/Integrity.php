<?php

namespace App\Services\License;

/**
 * Verifies the signed integrity manifest written by tools/build-release.ps1:
 * SHA-256 hashes of the license-related PHP files in the release build.
 */
class Integrity
{
    /** Files a release manifest must always cover. */
    const REQUIRED = array(
        'app/Services/License/LicenseManager.php',
        'app/Services/License/PublicKey.php',
        'app/Services/License/LicenseServer.php',
        'app/Services/License/Edition.php',
        'app/Http/Middleware/EnsureLicensed.php',
        'app/Providers/LicenseServiceProvider.php',
    );

    public static function manifestPath()
    {
        return base_path('app/Services/License/manifest.json');
    }

    public static function manifestExists()
    {
        return is_file(self::manifestPath());
    }

    /**
     * @return string '' when intact, otherwise the first failing file / reason
     */
    public static function failure($publicKey)
    {
        $text = @file_get_contents(self::manifestPath());
        if ($text === false) {
            return 'manifest missing';
        }
        $manifest = LicenseCrypto::verifyManifest($text, $publicKey);
        if ($manifest === null) {
            return 'manifest signature';
        }
        foreach (self::REQUIRED as $required) {
            if (!isset($manifest['files'][$required])) {
                return 'manifest incomplete: ' . $required;
            }
        }
        foreach ($manifest['files'] as $relative => $hash) {
            $file = base_path($relative);
            $actual = is_file($file) ? hash_file('sha256', $file) : '';
            if (!is_string($hash) || !hash_equals($hash, (string) $actual)) {
                return $relative;
            }
        }

        return '';
    }
}
