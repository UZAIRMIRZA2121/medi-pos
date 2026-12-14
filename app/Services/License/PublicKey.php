<?php

namespace App\Services\License;

/**
 * Ed25519 PUBLIC keys trusted by the app. Only the public halves ship.
 *
 *  - Master key (PARTS): private half stays on the owner's PC. Signs any
 *    license (also offline ones) and the integrity manifest.
 *    Regenerate with: php tools/license-generator/license.php keygen --patch
 *  - Online issuer key (ISSUER_PARTS): private half lives on the live server,
 *    which signs licenses when the admin approves a request. Licenses signed
 *    with it must check online with MediPOS's own server (see LicenseManager),
 *    so a stolen issuer key cannot make licenses that work for long.
 *    Regenerate with: php tools/license-generator/license.php keygen-issuer --patch
 */
final class PublicKey
{
    // @license-public-key-start
    const PARTS = array('wdGbX+GN+eO', 'C9TQFrjBRcI', 'ZoKLHXD756N', 'bzRklcBRcM=');
    // @license-public-key-end

    // @license-issuer-key-start
    const ISSUER_PARTS = array('VJzD8l6XXQN', 'aUehrrhqHnd', 'OJM2MDPtyAU', 'fWxZPSiQqs=');
    // @license-issuer-key-end

    private static $fake = null;
    private static $fakeIssuer = null;

    public static function bytes()
    {
        if (self::$fake !== null) {
            return self::$fake;
        }
        $raw = base64_decode(implode('', self::PARTS), true);

        return $raw === false ? '' : $raw;
    }

    /** Online issuer public key, or '' when this build has none. */
    public static function issuerBytes()
    {
        if (self::$fakeIssuer !== null) {
            return self::$fakeIssuer;
        }
        $raw = base64_decode(implode('', self::ISSUER_PARTS), true);

        return $raw === false ? '' : $raw;
    }

    /** Tests only: trust a throw-away key pair. */
    public static function fake($publicKey)
    {
        self::$fake = $publicKey;
    }

    /** Tests only: trust a throw-away online issuer key. */
    public static function fakeIssuer($publicKey)
    {
        self::$fakeIssuer = $publicKey;
    }
}
