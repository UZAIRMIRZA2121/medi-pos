<?php

namespace App\Services\License;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Loads, verifies and tracks the machine-bound license.
 *
 * Expiry never removes access to data: an expired, revoked or grace-expired
 * license still unwraps its runtime key on the right machine, so encrypted
 * settings stay readable the moment a renewed license is activated.
 */
class LicenseManager
{
    /** How far the clock may go back before the app locks (seconds). */
    const CLOCK_TOLERANCE = 21600;
    /** Tolerance against the newest sale timestamp (synced data may carry other clocks). */
    const SALE_CLOCK_TOLERANCE = 86400;
    const DEFAULT_GRACE_DAYS = 30;
    /** Seconds between online checks after a success / after a failed attempt. */
    const ONLINE_INTERVAL = 21600;
    const ONLINE_RETRY = 1800;
    /** Longest time a license signed by the online issuer key may stay offline. */
    const ONLINE_MAX_GRACE_DAYS = 14;
    const SIGNER_MASTER = 'master';
    const SIGNER_ONLINE = 'online';

    private $machine;
    private $memo = null;
    private $keysMemo = null;
    private $integrityMemo = null;

    public function __construct(MachineId $machine)
    {
        $this->machine = $machine;
    }

    public function machineId()
    {
        return $this->machine->get();
    }

    public function licensePath()
    {
        return config('license.path') ?: storage_path('app/license.lic');
    }

    public function statePath()
    {
        return config('license.state_path') ?: storage_path('app/license.state');
    }

    /**
     * Release builds (Edition::CLIENT or a signed manifest present) are always
     * enforced. The env switch can only turn enforcement on (dev / tests).
     */
    public function enforced()
    {
        return Edition::CLIENT || Integrity::manifestExists() || (bool) config('license.enforce', false);
    }

    public function forget()
    {
        $this->memo = null;
        $this->keysMemo = null;
        $this->integrityMemo = null;
    }

    /** @return LicenseStatus */
    public function status()
    {
        if ($this->memo !== null) {
            return $this->memo;
        }
        if (!$this->enforced()) {
            return $this->memo = new LicenseStatus(LicenseStatus::NOT_ENFORCED, $this->payloadIfAuthentic());
        }

        return $this->memo = $this->evaluate();
    }

    public function valid()
    {
        return $this->status()->ok();
    }

    /** Throw unless the license is usable. */
    public function assertValid()
    {
        $status = $this->status();
        if (!$status->ok()) {
            throw new LicenseException($status->code);
        }
    }

    /** Signed payload of the installed license (any state), or null. */
    public function payload()
    {
        return $this->payloadIfAuthentic();
    }

    /** customer_code used as a trace watermark on invoices and the footer. */
    public function watermark()
    {
        $payload = $this->payloadIfAuthentic();

        return $payload ? (string) ($payload['customer_code'] ?? '') : null;
    }

    public function maxStaff()
    {
        $payload = $this->payloadIfAuthentic();

        return ($payload && isset($payload['max_staff'])) ? (int) $payload['max_staff'] : null;
    }

    public function hasFeature($feature)
    {
        $payload = $this->payloadIfAuthentic();
        if (!$payload || !isset($payload['features']) || !is_array($payload['features'])) {
            return false;
        }

        return in_array('*', $payload['features'], true) || in_array($feature, $payload['features'], true);
    }

    /**
     * Runtime keys usable on this machine: [current, legacy...]. Empty when
     * there is no authentic license for this machine or the files were changed.
     */
    public function runtimeKeys()
    {
        if ($this->keysMemo !== null) {
            return $this->keysMemo;
        }
        if ($this->integrityFailure() !== '') {
            return $this->keysMemo = array();
        }
        $payload = $this->payloadIfAuthentic();

        return $this->keysMemo = $payload ? $this->keysFromPayload($payload) : array();
    }

    /**
     * Activate a license text. Re-encrypts protected settings with the new key
     * (reading them with any older key), so renewals and machine moves keep data.
     *
     * @return LicenseStatus
     */
    public function install($text)
    {
        list($result, $payload) = self::decodeTrusted($text);
        if ($result !== 'ok') {
            return new LicenseStatus($result === 'bad_signature' ? LicenseStatus::BAD_SIGNATURE : LicenseStatus::MALFORMED);
        }
        if (!$this->machineMatches($payload)) {
            return new LicenseStatus(LicenseStatus::WRONG_MACHINE, $payload);
        }
        $newKeys = $this->keysFromPayload($payload);
        if (!$newKeys) {
            return new LicenseStatus(LicenseStatus::WRONG_MACHINE, $payload);
        }
        $expires = $this->timestamp($payload['expires_at'] ?? null);
        if ($expires !== null && $this->now() > $expires) {
            return new LicenseStatus(LicenseStatus::EXPIRED, $payload);
        }

        $oldKeys = $this->runtimeKeysIgnoringIntegrity();

        $path = $this->licensePath();
        if (!is_dir(dirname($path))) {
            @mkdir(dirname($path), 0775, true);
        }
        if (is_file($path)) {
            @copy($path, $path . '.bak');
        }
        file_put_contents($path, trim($text) . "\n", LOCK_EX);
        $this->forget();

        try {
            SettingsVault::rekey($newKeys[0], array_merge($newKeys, $oldKeys));
        } catch (\Throwable $e) {
            Log::warning('License: settings re-key skipped: ' . $e->getMessage());
        }

        return $this->status();
    }

    /**
     * Ask the cloud whether this license is still active. Never throws.
     *
     * @return string 'active', 'revoked', 'skipped', 'not_due' or 'failed'
     */
    public function checkOnline($force = false)
    {
        $payload = $this->payloadIfAuthentic();
        $keys = $payload ? $this->keysFromPayload($payload) : array();
        if (!$payload || !$keys || empty($payload['check_url'])) {
            return 'skipped';
        }
        $state = new LicenseState($this->statePath(), $keys[0]);
        $now = $this->now();
        $licenseId = (string) ($payload['license_id'] ?? '');
        if (!$force) {
            $lastOk = $state->get('online_license') === $licenseId ? (int) $state->get('last_online_ok', 0) : 0;
            $lastTry = (int) $state->get('last_online_attempt', 0);
            if ($now - $lastOk < self::ONLINE_INTERVAL || $now - $lastTry < self::ONLINE_RETRY) {
                return 'not_due';
            }
        }
        $state->put(array('last_online_attempt' => $now));

        try {
            $response = Http::timeout(6)->connectTimeout(4)->acceptJson()->post($payload['check_url'], array(
                'license_id' => $licenseId,
                'customer_code' => $payload['customer_code'] ?? null,
                'store_user_id' => $payload['store_user_id'] ?? null,
                'issued_at' => $payload['issued_at'] ?? null,
                'machine_id' => $this->machineId(),
                'app_version' => config('app.version', env('APP_VERSION')),
                'signer' => $payload['_signer'] ?? self::SIGNER_MASTER,
            ));
        } catch (\Throwable $e) {
            return 'failed';
        }

        $body = $response->json();
        $remote = is_array($body) ? (string) ($body['license_status'] ?? '') : '';
        if ($remote === 'revoked') {
            $state->put(array(
                'revoked' => $licenseId,
                'revoked_message' => (string) ($body['message'] ?? ''),
            ));
            $this->forget();

            return 'revoked';
        }
        if ($response->successful() && $remote === 'active') {
            $updates = array('last_online_ok' => $now, 'online_license' => $licenseId);
            if ($state->get('revoked') === $licenseId) {
                $updates['revoked'] = null;
                $updates['revoked_message'] = null;
            }
            $state->put($updates);
            $this->forget();

            return 'active';
        }

        return 'failed';
    }

    /** @return LicenseStatus */
    protected function evaluate()
    {
        $broken = $this->integrityFailure();
        if ($broken !== '') {
            return new LicenseStatus(LicenseStatus::INTEGRITY, null, $broken);
        }

        $text = @file_get_contents($this->licensePath());
        if ($text === false || trim($text) === '') {
            return new LicenseStatus(LicenseStatus::MISSING);
        }
        list($result, $payload) = self::decodeTrusted($text);
        if ($result === 'bad_signature') {
            return new LicenseStatus(LicenseStatus::BAD_SIGNATURE);
        }
        if ($result !== 'ok') {
            return new LicenseStatus(LicenseStatus::MALFORMED);
        }
        if (!$this->machineMatches($payload)) {
            return new LicenseStatus(LicenseStatus::WRONG_MACHINE, $payload);
        }
        $keys = $this->keysFromPayload($payload);
        if (!$keys) {
            return new LicenseStatus(LicenseStatus::WRONG_MACHINE, $payload);
        }

        $now = $this->now();
        $licenseId = (string) ($payload['license_id'] ?? '');
        $issued = (int) $this->timestamp($payload['issued_at'] ?? null);
        $state = new LicenseState($this->statePath(), $keys[0]);

        $lastSeen = max((int) $state->get('last_seen', 0), $issued);
        if ($now + self::CLOCK_TOLERANCE < $lastSeen) {
            return new LicenseStatus(LicenseStatus::CLOCK_ROLLBACK, $payload);
        }
        $newestSale = $this->newestSaleTime();
        if ($newestSale !== null && $now + self::SALE_CLOCK_TOLERANCE < $newestSale) {
            return new LicenseStatus(LicenseStatus::CLOCK_ROLLBACK, $payload);
        }

        if ($now - (int) $state->get('last_seen', 0) > 300) {
            $state->put(array('last_seen' => max($now, (int) $state->get('last_seen', 0))));
        }

        $expires = $this->timestamp($payload['expires_at'] ?? null);
        if ($expires !== null && $now > $expires) {
            return new LicenseStatus(LicenseStatus::EXPIRED, $payload);
        }
        if ($licenseId !== '' && $state->get('revoked') === $licenseId) {
            return new LicenseStatus(LicenseStatus::REVOKED, $payload, (string) $state->get('revoked_message', ''));
        }

        $graceDays = array_key_exists('grace_days', $payload) ? (int) $payload['grace_days'] : self::DEFAULT_GRACE_DAYS;
        if ($graceDays > 0 && !empty($payload['check_url'])) {
            $lastOk = $state->get('online_license') === $licenseId ? (int) $state->get('last_online_ok', 0) : 0;
            $lastOk = max($lastOk, $issued);
            if ($now - $lastOk > $graceDays * 86400) {
                return new LicenseStatus(LicenseStatus::GRACE_EXPIRED, $payload);
            }
        }

        return new LicenseStatus(LicenseStatus::OK, $payload);
    }

    /**
     * Verify a license with the master key, then the online issuer key.
     *
     * A license signed by the online issuer key (live server, admin approval)
     * always checks online with MediPOS's own server and may stay offline for
     * at most ONLINE_MAX_GRACE_DAYS, whatever its payload says. So even a
     * stolen issuer key only makes licenses the server can refuse ("not
     * registered") and that lock within days.
     *
     * @return array{0: string, 1: array|null} like LicenseCrypto::decodeLicense,
     *               with payload['_signer'] = 'master' or 'online'
     */
    public static function decodeTrusted($text)
    {
        list($result, $payload) = LicenseCrypto::decodeLicense($text, PublicKey::bytes());
        if ($result === 'ok') {
            $payload['_signer'] = self::SIGNER_MASTER;

            return array($result, $payload);
        }
        $issuer = PublicKey::issuerBytes();
        if ($result !== 'bad_signature' || $issuer === '') {
            return array($result, $payload);
        }
        list($result, $payload) = LicenseCrypto::decodeLicense($text, $issuer);
        if ($result !== 'ok') {
            return array($result, $payload);
        }
        $grace = (int) ($payload['grace_days'] ?? self::ONLINE_MAX_GRACE_DAYS);
        $payload['grace_days'] = min(max($grace, 1), self::ONLINE_MAX_GRACE_DAYS);
        $payload['check_url'] = LicenseServer::checkUrl();
        $payload['_signer'] = self::SIGNER_ONLINE;

        return array($result, $payload);
    }

    /** '' when intact (or no manifest required), otherwise the failing file. */
    public function integrityFailure()
    {
        if ($this->integrityMemo !== null) {
            return $this->integrityMemo;
        }
        if (!Edition::CLIENT && !Integrity::manifestExists()) {
            return $this->integrityMemo = '';
        }

        return $this->integrityMemo = Integrity::failure(PublicKey::bytes());
    }

    private function runtimeKeysIgnoringIntegrity()
    {
        $payload = $this->payloadIfAuthentic();

        return $payload ? $this->keysFromPayload($payload) : array();
    }

    private function payloadIfAuthentic()
    {
        $text = @file_get_contents($this->licensePath());
        if ($text === false) {
            return null;
        }
        list($result, $payload) = self::decodeTrusted($text);

        return ($result === 'ok' && $this->machineMatches($payload)) ? $payload : null;
    }

    private function machineMatches($payload)
    {
        return hash_equals(
            LicenseCrypto::normalizeMachineId($this->machineId()),
            LicenseCrypto::normalizeMachineId($payload['machine_id'] ?? '')
        );
    }

    private function keysFromPayload($payload)
    {
        $machine = $this->machineId();
        $current = LicenseCrypto::unwrapKey($payload['runtime_key'] ?? '', $machine);
        if ($current === null) {
            return array();
        }
        $keys = array($current);
        foreach ((array) ($payload['legacy_keys'] ?? array()) as $wrapped) {
            $legacy = LicenseCrypto::unwrapKey($wrapped, $machine);
            if ($legacy !== null) {
                $keys[] = $legacy;
            }
        }

        return $keys;
    }

    private function newestSaleTime()
    {
        try {
            $value = DB::table('sales')->orderByDesc('id')->value('created_at');

            return $value ? Carbon::parse($value)->getTimestamp() : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function timestamp($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            return (int) $value;
        }
        $ts = strtotime((string) $value);

        return $ts === false ? null : $ts;
    }

    protected function now()
    {
        return Carbon::now()->getTimestamp();
    }
}
