<?php

namespace App\Services\License;

use App\Models\IssuedLicense;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Live server: signs licenses with the ONLINE issuer key when the admin
 * approves a request (or issues one by hand from a machine id).
 *
 * The private key is read from config('license.issuer_key'), a file outside
 * public_html. Same payload format as tools/license-generator/license.php,
 * so the client treats both alike, except that the client forces online
 * checks for issuer-signed licenses (LicenseManager::decodeTrusted).
 */
class LicenseIssuer
{
    const DEFAULT_GRACE_DAYS = 7;

    /** '' when licenses can be issued, otherwise what is wrong (shown to the admin). */
    public function problem(): string
    {
        if (!function_exists('sodium_crypto_sign_detached')) {
            return 'PHP sodium extension is not enabled on this server (cPanel > Select PHP Version > Extensions > sodium).';
        }
        if (PublicKey::issuerBytes() === '') {
            return 'This app version has no online issuer public key. Run "php tools/license-generator/license.php keygen-issuer --patch" on the owner PC and deploy.';
        }
        $path = (string) config('license.issuer_key');
        if ($path === '') {
            return 'LICENSE_ISSUER_KEY is not set in .env (full path of issuer.key, outside public_html).';
        }
        if (!is_file($path) || !is_readable($path)) {
            return "Issuer key file not found or not readable: {$path}";
        }
        $sk = base64_decode(trim((string) file_get_contents($path)), true);
        if ($sk === false || strlen($sk) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            return "{$path} is not a valid MediPOS issuer key.";
        }
        if (!hash_equals(PublicKey::issuerBytes(), sodium_crypto_sign_publickey_from_secretkey($sk))) {
            return 'The issuer key file does not belong to this app version (public key mismatch).';
        }

        return '';
    }

    public function ready(): bool
    {
        return $this->problem() === '';
    }

    /**
     * @param array $o machine_id, customer_name, customer_code, store_user_id?,
     *                 days? (0 or null = never expires), grace_days?, max_staff?
     */
    public function issue(array $o, ?int $issuedBy = null): IssuedLicense
    {
        $problem = $this->problem();
        if ($problem !== '') {
            throw new RuntimeException($problem);
        }
        $sk = base64_decode(trim((string) file_get_contents((string) config('license.issuer_key'))), true);

        $machine = LicenseCrypto::normalizeMachineId($o['machine_id'] ?? '');
        if (!self::validMachineId($machine)) {
            throw new RuntimeException('Machine ID must look like XXXXX-XXXXX-XXXXX-XXXXX.');
        }
        $code = self::cleanCode($o['customer_code'] ?? '');
        if ($code === '') {
            throw new RuntimeException('Customer code is required.');
        }
        $name = trim((string) ($o['customer_name'] ?? ''));
        if ($name === '') {
            throw new RuntimeException('Customer name is required.');
        }

        $now = time();
        $days = isset($o['days']) ? (int) $o['days'] : 365;
        $expires = $days > 0 ? $now + $days * 86400 : null;
        $grace = (int) ($o['grace_days'] ?? self::DEFAULT_GRACE_DAYS);
        $grace = min(max($grace, 1), LicenseManager::ONLINE_MAX_GRACE_DAYS);
        $maxStaff = isset($o['max_staff']) && $o['max_staff'] !== '' ? (int) $o['max_staff'] : null;

        // Same customer moving to a new PC: carry the keys of its earlier PCs,
        // so settings encrypted there stay readable after a backup restore.
        $legacy = array();
        $older = IssuedLicense::where('customer_code', $code)
            ->where('signer', LicenseManager::SIGNER_ONLINE)
            ->where('machine_id', '!=', $machine)
            ->orderByDesc('id')->pluck('machine_id')->unique()->take(5);
        foreach ($older as $oldMachine) {
            $legacy[] = LicenseCrypto::wrapKey(LicenseCrypto::deriveRuntimeKey($sk, $code, $oldMachine), $machine);
        }

        $payload = array(
            'v' => 1,
            'license_id' => bin2hex(random_bytes(8)),
            'customer_name' => $name,
            'customer_code' => $code,
            'store_user_id' => !empty($o['store_user_id']) ? (int) $o['store_user_id'] : null,
            'machine_id' => $machine,
            'issued_at' => gmdate('Y-m-d\TH:i:s\Z', $now),
            'expires_at' => $expires ? gmdate('Y-m-d\TH:i:s\Z', $expires) : null,
            'features' => array('*'),
            'max_staff' => $maxStaff,
            'grace_days' => $grace,
            'check_url' => LicenseServer::checkUrl(),
            'runtime_key' => LicenseCrypto::wrapKey(LicenseCrypto::deriveRuntimeKey($sk, $code, $machine), $machine),
            'legacy_keys' => $legacy,
        );
        $text = LicenseCrypto::encodeLicense($payload, $sk);

        return IssuedLicense::create(array(
            'license_id' => $payload['license_id'],
            'customer_code' => $code,
            'customer_name' => $name,
            'store_user_id' => $payload['store_user_id'],
            'machine_id' => $machine,
            'signer' => LicenseManager::SIGNER_ONLINE,
            'issued_at' => date('Y-m-d H:i:s', $now),
            'expires_at' => $expires ? date('Y-m-d H:i:s', $expires) : null,
            'grace_days' => $grace,
            'max_staff' => $maxStaff,
            'status' => 'active',
            'license_text' => $text,
            'issued_by' => $issuedBy,
        ));
    }

    public static function validMachineId(string $machine): bool
    {
        return (bool) preg_match('/^[0-9A-F]{5}(-[0-9A-F]{5}){3}$/', $machine);
    }

    public static function cleanCode($code): string
    {
        return substr(strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', (string) $code)), 0, 32);
    }

    /** Customer code suggestion from a shop name, e.g. "Al Shifa Pharmacy" -> ALSHIFAPH01. */
    public static function suggestCode(string $shopName): string
    {
        $base = substr(strtoupper(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($shopName))), 0, 9) ?: 'STORE';
        for ($i = 1; $i < 100; $i++) {
            $code = $base . str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            if (!IssuedLicense::where('customer_code', $code)->exists()) {
                return $code;
            }
        }

        return $base . strtoupper(Str::random(4));
    }
}
