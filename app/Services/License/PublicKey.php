<?php

namespace App\Services\License;

/**
 * The owner's Ed25519 PUBLIC key. Only the public half ships with the app;
 * the private key stays on the owner's PC (see docs/LICENSING.md).
 *
 * Regenerate with: php tools/license-generator/license.php keygen --patch
 */
final class PublicKey
{
    // @license-public-key-start
    const PARTS = array('wdGbX+GN+eO', 'C9TQFrjBRcI', 'ZoKLHXD756N', 'bzRklcBRcM=');
    // @license-public-key-end

    private static $fake = null;

    public static function bytes()
    {
        if (self::$fake !== null) {
            return self::$fake;
        }
        $raw = base64_decode(implode('', self::PARTS), true);

        return $raw === false ? '' : $raw;
    }

    /** Tests only: trust a throw-away key pair. */
    public static function fake($publicKey)
    {
        self::$fake = $publicKey;
    }
}
