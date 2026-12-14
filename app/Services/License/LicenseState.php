<?php

namespace App\Services\License;

/**
 * Local, HMAC-protected license state: last time the app saw the clock,
 * last successful online check and the revoked flag.
 *
 * The HMAC key comes from the license runtime key, so a state file cannot be
 * forged without a license for this machine. A missing or tampered state is
 * treated conservatively (falls back to the signed issued_at date), which
 * never helps an attacker.
 */
class LicenseState
{
    private $path;
    private $runtimeKey;
    private $data;

    public function __construct($path, $runtimeKey)
    {
        $this->path = $path;
        $this->runtimeKey = $runtimeKey;
        $this->data = $this->load();
    }

    public function get($key, $default = null)
    {
        return array_key_exists($key, $this->data) ? $this->data[$key] : $default;
    }

    public function put(array $values)
    {
        foreach ($values as $k => $v) {
            $this->data[$k] = $v;
        }
        $this->save();
    }

    public function all()
    {
        return $this->data;
    }

    private function load()
    {
        $raw = @file_get_contents($this->path);
        if ($raw === false || $raw === '') {
            return array();
        }
        $outer = json_decode($raw, true);
        if (!is_array($outer) || !isset($outer['d'], $outer['m']) || !is_string($outer['d'])) {
            return array();
        }
        if (!hash_equals(LicenseCrypto::mac($outer['d'], $this->runtimeKey), (string) $outer['m'])) {
            return array();
        }
        $data = json_decode($outer['d'], true);

        return is_array($data) ? $data : array();
    }

    private function save()
    {
        $dir = dirname($this->path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $d = json_encode($this->data);
        $tmp = $this->path . '.tmp';
        if (@file_put_contents($tmp, json_encode(array('d' => $d, 'm' => LicenseCrypto::mac($d, $this->runtimeKey))), LOCK_EX) !== false) {
            if (!@rename($tmp, $this->path)) {
                @copy($tmp, $this->path);
                @unlink($tmp);
            }
        }
    }
}
