<?php

namespace App\Services\License;

/**
 * Build edition marker. The source tree ships with CLIENT = false (cloud
 * server and development are not license-locked). tools/build-release.ps1
 * rewrites this to true in dist/ before obfuscating and signing, so every
 * client install is license-enforced. Changing it back in dist/ also breaks
 * the signed integrity manifest, which still enforces the license.
 */
final class Edition
{
    const CLIENT = false;
}
