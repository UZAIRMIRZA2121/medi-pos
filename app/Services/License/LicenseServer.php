<?php

namespace App\Services\License;

/**
 * MediPOS's own license server (the live cloud app).
 *
 * Release builds always use the built-in address: it is part of the signed
 * and obfuscated code, so editing .env cannot point a client at a fake
 * server that answers "active". Source checkouts (development, tests, the
 * live server itself) may override it with LICENSE_SERVER_URL.
 */
final class LicenseServer
{
    const URL = 'https://medipos.pk.mutech-studio.com/api';

    public static function base()
    {
        if (!Edition::CLIENT && !Integrity::manifestExists()) {
            $override = (string) config('license.server_url', '');
            if ($override !== '') {
                return rtrim($override, '/');
            }
        }

        return self::URL;
    }

    public static function checkUrl()
    {
        return self::base() . '/sync/license-check';
    }

    public static function requestUrl()
    {
        return self::base() . '/license/request';
    }

    public static function requestStatusUrl()
    {
        return self::base() . '/license/request-status';
    }
}
