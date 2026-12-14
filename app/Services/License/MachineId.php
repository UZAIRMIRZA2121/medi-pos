<?php

namespace App\Services\License;

/**
 * Derives a stable id for this Windows PC:
 * SHA-256 of Win32_ComputerSystemProduct.UUID + the system-drive volume serial.
 *
 * Both values survive reboots and XAMPP reinstalls; a Windows reinstall /
 * disk format changes the volume serial and needs a re-issued license.
 *
 * Resolved through the container, so tests can swap it:
 *   $this->app->instance(MachineId::class, new FixedMachineId('AAAAA-...'));
 */
class MachineId
{
    /** Re-read the hardware at most this often (seconds). */
    const CACHE_TTL = 21600;

    private $memo = null;

    public function get()
    {
        if ($this->memo !== null) {
            return $this->memo;
        }

        $cached = $this->readCache();
        if ($cached !== null) {
            return $this->memo = $cached;
        }

        $id = $this->compute();
        $this->writeCache($id);

        return $this->memo = $id;
    }

    /** Drop the cached value (after hardware changes). */
    public function forget()
    {
        $this->memo = null;
        @unlink($this->cachePath());
    }

    protected function compute()
    {
        if (DIRECTORY_SEPARATOR !== '\\') {
            // Non-Windows (cloud server, CI). Not used for client licensing.
            $seed = @file_get_contents('/etc/machine-id') ?: (string) gethostname();

            return LicenseCrypto::machineIdFrom('posix:' . trim($seed), '');
        }

        list($uuid, $serial) = $this->readWindowsPowerShell();
        if ($uuid === '' || $serial === '') {
            list($uuid2, $serial2) = $this->readWindowsWmic();
            $uuid = $uuid !== '' ? $uuid : $uuid2;
            $serial = $serial !== '' ? $serial : $serial2;
        }
        if ($serial === '') {
            $serial = $this->readVolSerial();
        }
        if ($uuid === '' && $serial === '') {
            return 'UNKNOWN';
        }

        return LicenseCrypto::machineIdFrom($uuid, $serial);
    }

    protected function readWindowsPowerShell()
    {
        $script = '$p=(Get-CimInstance -ClassName Win32_ComputerSystemProduct).UUID;'
            . '$d=$env:SystemDrive;'
            . '$s=(Get-CimInstance -ClassName Win32_LogicalDisk -Filter ("DeviceID=\'"+$d+"\'")).VolumeSerialNumber;'
            . 'Write-Output ("" + $p + "|" + $s)';
        $out = $this->run('powershell -NoProfile -NonInteractive -ExecutionPolicy Bypass -EncodedCommand '
            . base64_encode(mb_convert_encoding($script, 'UTF-16LE', 'UTF-8')));
        $parts = explode('|', trim((string) $out));
        if (count($parts) !== 2) {
            return array('', '');
        }

        return array($this->cleanUuid($parts[0]), $this->cleanSerial($parts[1]));
    }

    protected function readWindowsWmic()
    {
        $uuidOut = (string) $this->run('wmic csproduct get uuid');
        $uuid = '';
        foreach (preg_split('/\r?\n/', $uuidOut) as $line) {
            $line = trim($line);
            if ($line !== '' && strcasecmp($line, 'UUID') !== 0) {
                $uuid = $this->cleanUuid($line);
                break;
            }
        }
        $drive = getenv('SystemDrive') ?: 'C:';
        $serialOut = (string) $this->run('wmic logicaldisk where "DeviceID=\'' . $drive . '\'" get VolumeSerialNumber');
        $serial = '';
        foreach (preg_split('/\r?\n/', $serialOut) as $line) {
            $line = trim($line);
            if ($line !== '' && stripos($line, 'VolumeSerial') === false) {
                $serial = $this->cleanSerial($line);
                break;
            }
        }

        return array($uuid, $serial);
    }

    protected function readVolSerial()
    {
        $drive = getenv('SystemDrive') ?: 'C:';
        $out = (string) $this->run('cmd /c vol ' . $drive);
        if (preg_match('/([0-9A-F]{4})-([0-9A-F]{4})/i', $out, $m)) {
            return strtoupper($m[1] . $m[2]);
        }

        return '';
    }

    protected function run($command)
    {
        if (!function_exists('shell_exec')) {
            return '';
        }

        return @shell_exec($command . ' 2>NUL');
    }

    private function cleanUuid($value)
    {
        $value = strtoupper(trim((string) $value));

        return preg_match('/^[0-9A-F-]{16,}$/', $value) ? $value : '';
    }

    private function cleanSerial($value)
    {
        $value = strtoupper(str_replace('-', '', trim((string) $value)));

        return preg_match('/^[0-9A-F]{4,16}$/', $value) ? $value : '';
    }

    private function cachePath()
    {
        return storage_path('framework/medipos-machine.json');
    }

    /**
     * The cache is tied to the host name and expires, so a copied folder on
     * another PC recomputes its own id instead of reusing this one.
     */
    private function readCache()
    {
        $raw = @file_get_contents($this->cachePath());
        $data = $raw ? json_decode($raw, true) : null;
        if (!is_array($data) || empty($data['id']) || empty($data['at'])) {
            return null;
        }
        if (($data['host'] ?? '') !== (string) gethostname() || ($data['dir'] ?? '') !== base_path()) {
            return null;
        }
        $age = time() - (int) $data['at'];
        if ($age < 0 || $age > self::CACHE_TTL) {
            return null;
        }
        $check = hash('sha256', $data['id'] . '|' . $data['host'] . '|' . $data['at'] . '|' . $data['dir']);
        if (!hash_equals($check, (string) ($data['h'] ?? ''))) {
            return null;
        }

        return $data['id'] === 'UNKNOWN' ? null : $data['id'];
    }

    private function writeCache($id)
    {
        if ($id === 'UNKNOWN') {
            return;
        }
        $host = (string) gethostname();
        $at = time();
        $dir = base_path();
        @file_put_contents($this->cachePath(), json_encode(array(
            'id' => $id, 'host' => $host, 'at' => $at, 'dir' => $dir,
            'h' => hash('sha256', $id . '|' . $host . '|' . $at . '|' . $dir),
        )), LOCK_EX);
    }
}
