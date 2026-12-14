<?php

namespace App\Services\License;

/**
 * Pure crypto helpers shared by the app and the owner-only generator
 * (tools/license-generator requires this file directly, so it must not
 * depend on Laravel).
 *
 * License file format (JSON, safe to paste):
 *   {"v":1,"payload":"<base64 of the JSON payload bytes>","sig":"<base64 Ed25519 signature>"}
 *
 * The signature covers the exact payload bytes, so no JSON canonicalisation is needed.
 */
class LicenseCrypto
{
    const FORMAT_VERSION = 1;
    const SETTINGS_PREFIX = 'lk1:';

    /**
     * Stable, human-friendly machine id from the board UUID and the
     * system-drive volume serial: 20 hex chars in groups of five.
     */
    public static function machineIdFrom($uuid, $volumeSerial)
    {
        $uuid = strtoupper(trim((string) $uuid));
        $volumeSerial = strtoupper(str_replace(array('-', ' '), '', trim((string) $volumeSerial)));
        $hex = strtoupper(substr(hash('sha256', 'medipos-machine-v1|' . $uuid . '|' . $volumeSerial), 0, 20));

        return implode('-', str_split($hex, 5));
    }

    public static function normalizeMachineId($machineId)
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', (string) $machineId));
    }

    /**
     * Per-license runtime key. Derived from the owner's secret key, customer
     * code and machine id, so a renewed license for the same customer on the
     * same machine carries the same key and previously encrypted settings stay
     * readable. It looks random to anyone without the private key.
     */
    public static function deriveRuntimeKey($secretKey, $customerCode, $machineId)
    {
        $deriveKey = sodium_crypto_generichash('medipos-runtime-key-derive-v1', $secretKey, 32);

        return sodium_crypto_generichash(
            'rk|' . strtoupper((string) $customerCode) . '|' . self::normalizeMachineId($machineId),
            $deriveKey,
            32
        );
    }

    /** Key that wraps the runtime key inside the license: only this machine can unwrap it. */
    public static function machineKek($machineId)
    {
        return sodium_crypto_generichash('medipos-rk-wrap-v1|' . self::normalizeMachineId($machineId), '', 32);
    }

    public static function wrapKey($runtimeKey, $machineId)
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return base64_encode($nonce . sodium_crypto_secretbox($runtimeKey, $nonce, self::machineKek($machineId)));
    }

    /** @return string|null the raw 32-byte key, or null when it was wrapped for another machine */
    public static function unwrapKey($wrapped, $machineId)
    {
        $raw = base64_decode((string) $wrapped, true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
            return null;
        }
        $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $box = substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $key = sodium_crypto_secretbox_open($box, $nonce, self::machineKek($machineId));

        return ($key === false || strlen($key) !== 32) ? null : $key;
    }

    /** Sign a payload array and return the license file text. */
    public static function encodeLicense(array $payload, $secretKey)
    {
        $bytes = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $sig = sodium_crypto_sign_detached($bytes, $secretKey);

        return json_encode(array(
            'v' => self::FORMAT_VERSION,
            'payload' => base64_encode($bytes),
            'sig' => base64_encode($sig),
        ), JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n";
    }

    /**
     * Parse and verify a license file.
     *
     * @return array{0: string, 1: array|null} [result, payload] where result is
     *               'ok', 'malformed' or 'bad_signature'
     */
    public static function decodeLicense($text, $publicKey)
    {
        $outer = json_decode(trim((string) $text), true);
        if (!is_array($outer) || !isset($outer['payload'], $outer['sig'])) {
            return array('malformed', null);
        }
        $bytes = base64_decode((string) $outer['payload'], true);
        $sig = base64_decode((string) $outer['sig'], true);
        if ($bytes === false || $sig === false || strlen($sig) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return array('malformed', null);
        }
        if (strlen((string) $publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || !sodium_crypto_sign_verify_detached($sig, $bytes, $publicKey)) {
            return array('bad_signature', null);
        }
        $payload = json_decode($bytes, true);
        if (!is_array($payload) || empty($payload['machine_id']) || empty($payload['runtime_key'])) {
            return array('malformed', null);
        }

        return array('ok', $payload);
    }

    /** Settings encryption key derived from a runtime key. */
    public static function settingsKey($runtimeKey)
    {
        return sodium_crypto_generichash('medipos-settings-v1', $runtimeKey, 32);
    }

    public static function seal($plaintext, $runtimeKey)
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return self::SETTINGS_PREFIX . base64_encode($nonce . sodium_crypto_secretbox((string) $plaintext, $nonce, self::settingsKey($runtimeKey)));
    }

    public static function isSealed($value)
    {
        return is_string($value) && strncmp($value, self::SETTINGS_PREFIX, strlen(self::SETTINGS_PREFIX)) === 0;
    }

    /** @return string|null plaintext, or null when the key does not match */
    public static function open($sealed, $runtimeKey)
    {
        $raw = base64_decode(substr((string) $sealed, strlen(self::SETTINGS_PREFIX)), true);
        if ($raw === false || strlen($raw) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
            return null;
        }
        $plain = sodium_crypto_secretbox_open(
            substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),
            self::settingsKey($runtimeKey)
        );

        return $plain === false ? null : $plain;
    }

    /** HMAC for local state files, keyed by the runtime key. */
    public static function mac($data, $runtimeKey)
    {
        return bin2hex(sodium_crypto_generichash((string) $data, sodium_crypto_generichash('medipos-state-v1', $runtimeKey, 32), 32));
    }

    /** Sign an integrity manifest (build script). */
    public static function signManifest(array $manifest, $secretKey)
    {
        return self::encodeLicense($manifest, $secretKey);
    }

    /** @return array|null the manifest when the signature is valid */
    public static function verifyManifest($text, $publicKey)
    {
        $outer = json_decode(trim((string) $text), true);
        if (!is_array($outer) || !isset($outer['payload'], $outer['sig'])) {
            return null;
        }
        $bytes = base64_decode((string) $outer['payload'], true);
        $sig = base64_decode((string) $outer['sig'], true);
        if ($bytes === false || $sig === false || strlen($sig) !== SODIUM_CRYPTO_SIGN_BYTES
            || strlen((string) $publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES
            || !sodium_crypto_sign_verify_detached($sig, $bytes, $publicKey)) {
            return null;
        }
        $manifest = json_decode($bytes, true);

        return (is_array($manifest) && isset($manifest['files']) && is_array($manifest['files'])) ? $manifest : null;
    }
}
