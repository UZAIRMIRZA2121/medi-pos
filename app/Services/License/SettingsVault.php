<?php

namespace App\Services\License;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Encrypts a few critical settings with the license runtime key, so the app
 * cannot simply be "unlocked" by deleting the checks: without a license for
 * this machine the store/print identity cannot be read.
 *
 * Data-safety rules:
 *  - Values without the "lk1:" prefix are plaintext and pass through as-is
 *    (cloud server, old rows, unlicensed dev installs).
 *  - New values are only encrypted when a runtime key is available.
 *  - Re-keying never overwrites a value it cannot decrypt.
 *  - Sync sends plaintext to the cloud and encrypts what it pulls.
 */
class SettingsVault
{
    const COLUMNS = array(
        'print_settings' => array('name', 'desc', 'address', 'footer'),
        'business_settings' => array('fbr_token', 'whatsapp_access_token'),
    );

    public static function keys()
    {
        return app(LicenseManager::class)->runtimeKeys();
    }

    public static function encrypt($value)
    {
        if ($value === null || $value === '' || LicenseCrypto::isSealed($value)) {
            return $value;
        }
        $keys = self::keys();

        return $keys ? LicenseCrypto::seal((string) $value, $keys[0]) : $value;
    }

    /** @throws LicenseException when the value cannot be decrypted on this machine */
    public static function decrypt($value)
    {
        if (!LicenseCrypto::isSealed($value)) {
            return $value;
        }
        $keys = self::keys();
        $plain = self::tryDecrypt($value, $keys);
        if ($plain === null) {
            $manager = app(LicenseManager::class);
            $code = $manager->status()->code;
            if ($keys && $code === LicenseStatus::OK) {
                // Licensed machine, but the value came from another install
                // (e.g. a foreign backup): show it as empty, never lock a valid user.
                Log::warning('License: a protected setting could not be decrypted on this machine.');

                return null;
            }
            throw new LicenseException($code === LicenseStatus::OK || $code === LicenseStatus::NOT_ENFORCED ? LicenseStatus::MISSING : $code);
        }

        return $plain;
    }

    public static function tryDecrypt($value, array $keys)
    {
        if (!LicenseCrypto::isSealed($value)) {
            return $value;
        }
        foreach ($keys as $key) {
            $plain = LicenseCrypto::open($value, $key);
            if ($plain !== null) {
                return $plain;
            }
        }

        return null;
    }

    /**
     * Re-encrypt every protected column with $newKey, reading with any of
     * $readKeys (or plaintext). Does not touch updated_at.
     */
    public static function rekey($newKey, array $readKeys)
    {
        foreach (self::COLUMNS as $table => $columns) {
            if (!self::tableHasColumns($table, $columns)) {
                continue;
            }
            $rows = DB::table($table)->select(array_merge(array('id'), $columns))->get();
            foreach ($rows as $row) {
                $update = array();
                foreach ($columns as $column) {
                    $value = $row->{$column};
                    if ($value === null || $value === '') {
                        continue;
                    }
                    $plain = self::tryDecrypt($value, $readKeys);
                    if ($plain === null) {
                        Log::warning("License: could not re-key {$table}.{$column} for row {$row->id}; left unchanged.");
                        continue;
                    }
                    $update[$column] = LicenseCrypto::seal($plain, $newKey);
                }
                if ($update) {
                    DB::table($table)->where('id', $row->id)->update($update);
                }
            }
        }
    }

    /**
     * Decrypt protected columns before a row is pushed to the cloud.
     * Returns null when a value cannot be decrypted (row must not be sent).
     */
    public static function exportRow($table, $row)
    {
        if (!isset(self::COLUMNS[$table])) {
            return $row;
        }
        $isObject = is_object($row);
        $data = (array) $row;
        $keys = self::keys();
        foreach (self::COLUMNS[$table] as $column) {
            if (!array_key_exists($column, $data) || $data[$column] === null || $data[$column] === '') {
                continue;
            }
            $plain = self::tryDecrypt($data[$column], $keys);
            if ($plain === null) {
                return null;
            }
            $data[$column] = $plain;
        }

        return $isObject ? (object) $data : $data;
    }

    /** Encrypt protected columns of a row pulled from the cloud. */
    public static function importRow($table, array $row)
    {
        if (!isset(self::COLUMNS[$table])) {
            return $row;
        }
        foreach (self::COLUMNS[$table] as $column) {
            if (array_key_exists($column, $row)) {
                $row[$column] = self::encrypt($row[$column]);
            }
        }

        return $row;
    }

    private static function tableHasColumns($table, array $columns)
    {
        try {
            $schema = DB::getSchemaBuilder();

            return $schema->hasTable($table) && $schema->hasColumns($table, $columns);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
