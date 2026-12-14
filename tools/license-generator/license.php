<?php
/**
 * MediPOS license generator — OWNER ONLY. Never ship this folder or the
 * private key to a client (tools/build-release.ps1 excludes tools/).
 *
 * Usage (from the project root):
 *   php tools/license-generator/license.php keygen [--patch] [--force]
 *   php tools/license-generator/license.php keygen-issuer [--patch] [--force]
 *         Online issuer key for the live server's admin panel. Writes
 *         %USERPROFILE%\.medipos-license\issuer.key: upload that file to the
 *         live server OUTSIDE public_html and set LICENSE_ISSUER_KEY in its .env.
 *   php tools/license-generator/license.php issue --machine=XXXXX-XXXXX-XXXXX-XXXXX
 *         --customer-name="Al Shifa Pharmacy" --customer-code=ALSHIFA01
 *         [--store-user-id=12] [--days=365 | --expires=2027-12-31 | --expires=never]
 *         [--features=*] [--max-staff=5] [--grace-days=30 | --grace-days=0]
 *         [--check-url=https://.../api/sync/license-check]
 *         [--carry-from-machine=OLD-MACHINE-ID] [--out=file.lic]
 *   php tools/license-generator/license.php inspect file.lic
 *   php tools/license-generator/license.php sign-manifest --root=dist --list=files.txt
 *
 * Private key location (first found wins):
 *   --key=PATH, env MEDIPOS_LICENSE_KEY, %USERPROFILE%\.medipos-license\private.key
 */

require __DIR__ . '/../../app/Services/License/LicenseCrypto.php';

use App\Services\License\LicenseCrypto;

const DEFAULT_CHECK_URL = 'https://medipos.pk.mutech-studio.com/api/sync/license-check';

function fail($message)
{
    fwrite(STDERR, "ERROR: {$message}\n");
    exit(1);
}

function options(array $argv)
{
    $opts = array();
    $args = array();
    foreach (array_slice($argv, 2) as $arg) {
        if (preg_match('/^--([a-z0-9-]+)(?:=(.*))?$/i', $arg, $m)) {
            $opts[strtolower($m[1])] = isset($m[2]) ? $m[2] : true;
        } else {
            $args[] = $arg;
        }
    }

    return array($opts, $args);
}

function home_dir()
{
    $home = getenv('USERPROFILE') ?: getenv('HOME');

    return $home ? rtrim($home, '\\/') : __DIR__;
}

function key_path(array $opts)
{
    if (!empty($opts['key']) && $opts['key'] !== true) {
        return $opts['key'];
    }
    if (getenv('MEDIPOS_LICENSE_KEY')) {
        return getenv('MEDIPOS_LICENSE_KEY');
    }

    return home_dir() . DIRECTORY_SEPARATOR . '.medipos-license' . DIRECTORY_SEPARATOR . 'private.key';
}

function load_secret_key(array $opts)
{
    $path = key_path($opts);
    if (!is_file($path)) {
        fail("Private key not found at {$path}. Run 'keygen' first or pass --key=PATH.");
    }
    $sk = base64_decode(trim(file_get_contents($path)), true);
    if ($sk === false || strlen($sk) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
        fail("{$path} is not a valid MediPOS private key.");
    }

    return $sk;
}

function public_key_file()
{
    return __DIR__ . '/../../app/Services/License/PublicKey.php';
}

function patch_public_key($publicKey, $const = 'PARTS', $marker = 'license-public-key')
{
    $file = public_key_file();
    $src = file_get_contents($file);
    $b64 = base64_encode($publicKey);
    $parts = str_split($b64, 11);
    $const = '    const ' . $const . ' = array(' . implode(', ', array_map(function ($p) {
        return "'" . $p . "'";
    }, $parts)) . ');';
    $new = preg_replace(
        '#(// @' . $marker . '-start\R).*?(\R\s*// @' . $marker . '-end)#s',
        '${1}' . str_replace('$', '\$', $const) . '${2}',
        $src,
        1,
        $count
    );
    if ($count !== 1) {
        fail('Could not find the public key markers in ' . $file);
    }
    file_put_contents($file, $new);
}

function iso($ts)
{
    return gmdate('Y-m-d\TH:i:s\Z', $ts);
}

list($opts, $args) = options($argv);
$command = isset($argv[1]) ? $argv[1] : 'help';

switch ($command) {
    case 'keygen':
        $path = key_path($opts);
        if (is_file($path) && empty($opts['force'])) {
            fail("{$path} already exists. A new key pair makes every issued license invalid. Use --force only if you really mean it.");
        }
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0700, true);
        }
        $pair = sodium_crypto_sign_keypair();
        $sk = sodium_crypto_sign_secretkey($pair);
        $pk = sodium_crypto_sign_publickey($pair);
        file_put_contents($path, base64_encode($sk) . "\n");
        @chmod($path, 0600);
        echo "Private key written to: {$path}\n";
        echo "KEEP IT SECRET. Back it up (e.g. on a USB drive). Never commit or copy it to a client PC.\n";
        echo 'Public key (base64): ' . base64_encode($pk) . "\n";
        if (!empty($opts['patch'])) {
            patch_public_key($pk);
            echo "Patched app/Services/License/PublicKey.php with the new public key.\n";
        } else {
            echo "Run again with --patch (or copy the public key into PublicKey.php) so the app trusts it.\n";
        }
        exit(0);

    case 'keygen-issuer':
        $path = (!empty($opts['key']) && $opts['key'] !== true) ? $opts['key']
            : (getenv('MEDIPOS_ISSUER_KEY') ?: home_dir() . DIRECTORY_SEPARATOR . '.medipos-license' . DIRECTORY_SEPARATOR . 'issuer.key');
        if (is_file($path) && empty($opts['force'])) {
            fail("{$path} already exists. A new issuer key makes every license issued by the admin panel invalid. Use --force only if you really mean it.");
        }
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0700, true);
        }
        $pair = sodium_crypto_sign_keypair();
        file_put_contents($path, base64_encode(sodium_crypto_sign_secretkey($pair)) . "\n");
        @chmod($path, 0600);
        $pk = sodium_crypto_sign_publickey($pair);
        echo "Issuer key written to: {$path}\n";
        echo "Upload it to the live server OUTSIDE public_html (e.g. /home/<user>/medipos-license/issuer.key)\n";
        echo "and set LICENSE_ISSUER_KEY=<that path> in the live .env. Never copy it to a client PC.\n";
        echo 'Issuer public key (base64): ' . base64_encode($pk) . "\n";
        if (!empty($opts['patch'])) {
            patch_public_key($pk, 'ISSUER_PARTS', 'license-issuer-key');
            echo "Patched app/Services/License/PublicKey.php (ISSUER_PARTS). Deploy it to the live server and rebuild the installer.\n";
        }
        exit(0);

    case 'public-key':
        $sk = load_secret_key($opts);
        echo base64_encode(sodium_crypto_sign_publickey_from_secretkey($sk)) . "\n";
        if (!empty($opts['patch'])) {
            patch_public_key(sodium_crypto_sign_publickey_from_secretkey($sk));
            echo "Patched PublicKey.php\n";
        }
        exit(0);

    case 'issue':
        $sk = load_secret_key($opts);
        foreach (array('machine', 'customer-name', 'customer-code') as $required) {
            if (empty($opts[$required]) || $opts[$required] === true) {
                fail("--{$required} is required.");
            }
        }
        $machine = LicenseCrypto::normalizeMachineId($opts['machine']);
        if (!preg_match('/^[0-9A-F]{5}(-[0-9A-F]{5}){3}$/', $machine)) {
            fail("Machine id '{$opts['machine']}' does not look like XXXXX-XXXXX-XXXXX-XXXXX.");
        }
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', $opts['customer-code']));
        $now = time();
        if (isset($opts['expires']) && $opts['expires'] === 'never') {
            $expires = null;
        } elseif (!empty($opts['expires']) && $opts['expires'] !== true) {
            $ts = strtotime($opts['expires'] . ' 23:59:59 UTC');
            if ($ts === false) {
                fail('Invalid --expires date. Use YYYY-MM-DD or never.');
            }
            $expires = iso($ts);
        } else {
            $days = isset($opts['days']) ? (int) $opts['days'] : 365;
            $expires = iso($now + $days * 86400);
        }
        $features = isset($opts['features']) && $opts['features'] !== true
            ? array_values(array_filter(array_map('trim', explode(',', $opts['features']))))
            : array('*');
        $checkUrl = isset($opts['check-url']) ? ($opts['check-url'] === true ? '' : $opts['check-url'])
            : (getenv('MEDIPOS_LICENSE_CHECK_URL') ?: DEFAULT_CHECK_URL);

        $runtimeKey = LicenseCrypto::deriveRuntimeKey($sk, $code, $machine);
        $legacy = array();
        if (!empty($opts['carry-from-machine']) && $opts['carry-from-machine'] !== true) {
            $old = LicenseCrypto::normalizeMachineId($opts['carry-from-machine']);
            $legacy[] = LicenseCrypto::wrapKey(LicenseCrypto::deriveRuntimeKey($sk, $code, $old), $machine);
        }

        $payload = array(
            'v' => 1,
            'license_id' => bin2hex(random_bytes(8)),
            'customer_name' => (string) $opts['customer-name'],
            'customer_code' => $code,
            'store_user_id' => isset($opts['store-user-id']) ? (int) $opts['store-user-id'] : null,
            'machine_id' => $machine,
            'issued_at' => iso($now),
            'expires_at' => $expires,
            'features' => $features,
            'max_staff' => isset($opts['max-staff']) ? (int) $opts['max-staff'] : null,
            'grace_days' => isset($opts['grace-days']) ? (int) $opts['grace-days'] : 30,
            'check_url' => $checkUrl !== '' ? $checkUrl : null,
            'runtime_key' => LicenseCrypto::wrapKey($runtimeKey, $machine),
            'legacy_keys' => $legacy,
        );
        $text = LicenseCrypto::encodeLicense($payload, $sk);

        $out = (!empty($opts['out']) && $opts['out'] !== true) ? $opts['out']
            : __DIR__ . '/issued/' . $code . '-' . gmdate('Ymd-His', $now) . '.lic';
        if (!is_dir(dirname($out))) {
            mkdir(dirname($out), 0700, true);
        }
        file_put_contents($out, $text);
        echo "License written: {$out}\n";
        echo "  Customer : {$payload['customer_name']} ({$code})\n";
        echo "  Machine  : {$machine}\n";
        echo '  Expires  : ' . ($expires ?: 'never') . "\n";
        echo '  Grace    : ' . ($payload['grace_days'] > 0 && $payload['check_url'] ? $payload['grace_days'] . ' days offline' : 'no online check required') . "\n";
        exit(0);

    case 'inspect':
        $file = isset($args[0]) ? $args[0] : '';
        if (!is_file($file)) {
            fail('Give a .lic file to inspect.');
        }
        $pk = null;
        if (is_file(key_path($opts))) {
            $pk = sodium_crypto_sign_publickey_from_secretkey(load_secret_key($opts));
        }
        $outer = json_decode(file_get_contents($file), true);
        $payload = is_array($outer) ? json_decode((string) base64_decode($outer['payload'] ?? ''), true) : null;
        if (!is_array($payload)) {
            fail('Not a MediPOS license file.');
        }
        if ($pk !== null) {
            list($result) = LicenseCrypto::decodeLicense(file_get_contents($file), $pk);
            echo "Signature: {$result}\n";
        }
        unset($payload['runtime_key'], $payload['legacy_keys']);
        echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
        exit(0);

    case 'sign-manifest':
        $sk = load_secret_key($opts);
        $root = rtrim((string) ($opts['root'] ?? ''), '\\/');
        $list = (string) ($opts['list'] ?? '');
        if ($root === '' || !is_dir($root) || !is_file($list)) {
            fail('Use --root=DIST_DIR --list=FILE_WITH_RELATIVE_PATHS');
        }
        $files = array();
        foreach (preg_split('/\R/', trim(file_get_contents($list))) as $rel) {
            $rel = str_replace('\\', '/', trim($rel));
            if ($rel === '') {
                continue;
            }
            $abs = $root . '/' . $rel;
            if (!is_file($abs)) {
                fail("Manifest file missing in build: {$rel}");
            }
            $files[$rel] = hash_file('sha256', $abs);
        }
        $manifest = array('edition' => 'client', 'built_at' => iso(time()), 'files' => $files);
        file_put_contents($root . '/app/Services/License/manifest.json', LicenseCrypto::signManifest($manifest, $sk));
        echo 'Signed integrity manifest for ' . count($files) . " files.\n";
        exit(0);

    default:
        echo "Commands: keygen, keygen-issuer, public-key, issue, inspect, sign-manifest. See the header of this file or docs/LICENSING.md.\n";
        exit($command === 'help' ? 0 : 1);
}
