<?php

return [
    /*
    | Turn license enforcement ON in a source checkout (development / tests).
    | Release builds made by tools/build-release.ps1 are always enforced and
    | ignore this value; it can never switch enforcement off.
    */
    'enforce' => (bool) env('LICENSE_ENFORCE', false),

    // Where the activated license and its local state live.
    'path' => storage_path('app/license.lic'),
    'state_path' => storage_path('app/license.state'),

    // Client: pending online license request (token from the live server).
    'request_path' => storage_path('app/license-request.json'),

    /*
    | Live server only: private ONLINE issuer key that signs licenses when the
    | admin approves a request. Keep it outside public_html, e.g.
    | /home/<cpanel-user>/medipos-license/issuer.key
    */
    'issuer_key' => env('LICENSE_ISSUER_KEY'),

    // Development / tests only: another license server. Release builds ignore it.
    'server_url' => env('LICENSE_SERVER_URL', ''),
];
