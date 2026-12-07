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
];
