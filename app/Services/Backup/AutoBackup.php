<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Desktop (SQLite) automatic backups.
 *
 * Every N hours (chosen in Store Settings -> Backup, 1 hour to 7 days) a full
 * copy of the database is written as a .sqlite file to a folder on the PC,
 * by default Downloads\MediPOS Backups. The file can be restored as it is in
 * Settings -> Backup -> Restore, or on the login page of a new install.
 *
 * Runs from the scheduler (medipos:auto-backup, every minute while MediPOS is
 * open). When the app was closed for longer than the interval, the backup is
 * taken within a minute of opening it.
 *
 * Settings live in storage/app/auto-backup.json, outside the database, so
 * restoring a backup never changes them.
 */
class AutoBackup
{
    /** minutes => label */
    const INTERVALS = [
        60 => '1 hour',
        120 => '2 hours',
        180 => '3 hours',
        240 => '4 hours',
        360 => '6 hours',
        480 => '8 hours',
        720 => '12 hours',
        1440 => '24 hours (1 day)',
        2880 => '2 days',
        4320 => '3 days',
        7200 => '5 days',
        10080 => '7 days',
    ];
    const DEFAULT_INTERVAL = 1440;
    const DEFAULT_KEEP = 30;
    const FILE_PREFIX = 'MediPOS-backup-';
    /** After a failed attempt, wait this long before trying again (seconds). */
    const RETRY_AFTER = 900;

    public function supported(): bool
    {
        return config('database.default') === 'sqlite';
    }

    public function settingsPath(): string
    {
        return storage_path('app/auto-backup.json');
    }

    public static function defaultFolder(): string
    {
        $home = getenv('USERPROFILE') ?: getenv('HOME');
        if ($home && is_dir($home)) {
            return rtrim($home, '\\/') . DIRECTORY_SEPARATOR . 'Downloads' . DIRECTORY_SEPARATOR . 'MediPOS Backups';
        }

        return storage_path('app' . DIRECTORY_SEPARATOR . 'backups');
    }

    /** enabled, interval (minutes), folder, keep, last_backup_at, last_file, last_error, last_attempt_at */
    public function settings(): array
    {
        $raw = @file_get_contents($this->settingsPath());
        $saved = $raw === false ? [] : (json_decode($raw, true) ?: []);

        $settings = array_merge([
            'enabled' => true,
            'interval' => self::DEFAULT_INTERVAL,
            'folder' => self::defaultFolder(),
            'keep' => self::DEFAULT_KEEP,
            'last_backup_at' => null,
            'last_file' => null,
            'last_error' => null,
            'last_attempt_at' => null,
        ], $saved);
        if (!isset(self::INTERVALS[(int) $settings['interval']])) {
            $settings['interval'] = self::DEFAULT_INTERVAL;
        }

        return $settings;
    }

    public function save(array $changes): array
    {
        $settings = array_merge($this->settings(), $changes);
        $path = $this->settingsPath();
        if (!is_dir(dirname($path))) {
            @mkdir(dirname($path), 0775, true);
        }
        file_put_contents($path, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);

        return $settings;
    }

    /** Unix time of the next automatic backup, or null when switched off. */
    public function nextAt(): ?int
    {
        $s = $this->settings();
        if (!$s['enabled'] || !$this->supported()) {
            return null;
        }
        if (!$s['last_backup_at']) {
            return time();
        }

        return (int) $s['last_backup_at'] + (int) $s['interval'] * 60;
    }

    public function due(): bool
    {
        $next = $this->nextAt();
        if ($next === null || time() + 30 < $next) {
            return false;
        }
        $s = $this->settings();

        // Do not retry a failing backup every minute.
        return !($s['last_error'] && $s['last_attempt_at'] && time() - (int) $s['last_attempt_at'] < self::RETRY_AFTER);
    }

    /**
     * Folder must be a full path (C:\..., D:\..., \\server\share or /...) that can be created and written.
     *
     * @return string '' when usable, otherwise the problem
     */
    public static function folderProblem(string $folder): string
    {
        if (!preg_match('#^([A-Za-z]:[\\\\/]|\\\\\\\\|/)#', $folder)) {
            return 'Please give a full folder path, e.g. D:\\MediPOS Backups';
        }
        if (!is_dir($folder) && !@mkdir($folder, 0775, true)) {
            return "The folder could not be created: {$folder}";
        }
        $probe = rtrim($folder, '\\/') . DIRECTORY_SEPARATOR . '.medipos-write-test';
        if (@file_put_contents($probe, 'ok') === false) {
            return "MediPOS cannot write to this folder: {$folder}";
        }
        @unlink($probe);

        return '';
    }

    /** The folder picker needs Windows: the desktop app's PHP runs on the shop's own PC. */
    public static function canPickFolder(): bool
    {
        return PHP_OS_FAMILY === 'Windows' && function_exists('proc_open');
    }

    /**
     * Open the Windows "choose a folder" dialog on this PC and wait for the user.
     *
     * @return string|null the chosen folder, or null when cancelled
     */
    public static function pickFolder(?string $start = null): ?string
    {
        if (!self::canPickFolder()) {
            throw new RuntimeException('The folder picker is only available in the desktop app on Windows.');
        }

        // The start folder goes in through an environment variable, never into the script text.
        $script = <<<'PS'
Add-Type -AssemblyName System.Windows.Forms
[Console]::OutputEncoding = [Text.Encoding]::UTF8
$owner = New-Object System.Windows.Forms.Form
$owner.TopMost = $true
$owner.ShowInTaskbar = $false
$owner.StartPosition = 'CenterScreen'
$owner.Size = New-Object System.Drawing.Size(1, 1)
$owner.Opacity = 0
$owner.Show()
$owner.Activate()
$dialog = New-Object System.Windows.Forms.FolderBrowserDialog
$dialog.Description = 'MediPOS: choose the folder for automatic backups'
$dialog.ShowNewFolderButton = $true
$start = $env:MEDIPOS_PICK_START
if ($start -and (Test-Path -LiteralPath $start -PathType Container)) { $dialog.SelectedPath = $start }
$result = $dialog.ShowDialog($owner)
$owner.Close()
if ($result -eq [System.Windows.Forms.DialogResult]::OK) { [Console]::Out.Write('OK:' + $dialog.SelectedPath) } else { [Console]::Out.Write('CANCEL') }
PS;
        $root = getenv('SystemRoot') ?: 'C:\\Windows';
        $powershell = $root . '\\System32\\WindowsPowerShell\\v1.0\\powershell.exe';
        if (!is_file($powershell)) {
            $powershell = 'powershell.exe';
        }
        $encoded = base64_encode(mb_convert_encoding($script, 'UTF-16LE', 'UTF-8'));
        $env = getenv();
        $env['MEDIPOS_PICK_START'] = (string) $start;

        @set_time_limit(0);
        $process = proc_open(
            [$powershell, '-NoProfile', '-STA', '-ExecutionPolicy', 'Bypass', '-EncodedCommand', $encoded],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            null,
            $env,
            ['bypass_shell' => true, 'suppress_errors' => true]
        );
        if (!is_resource($process)) {
            throw new RuntimeException('Could not open the folder picker.');
        }
        $out = stream_get_contents($pipes[1]);
        $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);

        $out = trim((string) $out);
        if ($out === 'CANCEL') {
            return null;
        }
        if (str_starts_with($out, 'OK:') && strlen($out) > 3) {
            return substr($out, 3);
        }

        throw new RuntimeException('The folder picker did not work: ' . trim(strtok((string) $err, "\r\n") ?: 'no answer'));
    }

    /**
     * Write a consistent copy of the live SQLite database to $target.
     * VACUUM INTO reads a snapshot, so sales made meanwhile cannot corrupt it.
     */
    public static function snapshot(string $target): void
    {
        if (config('database.default') !== 'sqlite') {
            throw new RuntimeException('Automatic backups are only for the desktop (SQLite) app.');
        }
        @unlink($target);
        try {
            DB::statement('VACUUM INTO ?', [$target]);
        } catch (\Throwable $e) {
            // e.g. inside a transaction: fall back to copying the file.
            $source = config('database.connections.sqlite.database');
            if (!$source || $source === ':memory:' || !@copy($source, $target)) {
                throw new RuntimeException('Could not copy the database: ' . $e->getMessage());
            }
        }
        $handle = @fopen($target, 'rb');
        $header = $handle ? fread($handle, 16) : '';
        if ($handle) {
            fclose($handle);
        }
        if ($header !== "SQLite format 3\0") {
            @unlink($target);
            throw new RuntimeException('The backup file was not written correctly.');
        }
    }

    /** Take a backup now. @return string the backup file */
    public function run(): string
    {
        $s = $this->settings();
        $now = time();
        try {
            $problem = self::folderProblem((string) $s['folder']);
            if ($problem !== '') {
                throw new RuntimeException($problem);
            }
            $folder = rtrim($s['folder'], '\\/');
            $file = $folder . DIRECTORY_SEPARATOR . self::FILE_PREFIX . date('Y-m-d_H-i-s', $now) . '.sqlite';
            $tmp = $file . '.part';
            self::snapshot($tmp);
            if (!@rename($tmp, $file)) {
                @unlink($tmp);
                throw new RuntimeException("Could not save {$file}");
            }
            $this->prune($folder, max(1, (int) $s['keep']));
        } catch (\Throwable $e) {
            $this->save(['last_error' => $e->getMessage(), 'last_attempt_at' => $now]);
            throw $e;
        }
        $this->save(['last_backup_at' => $now, 'last_file' => $file, 'last_error' => null, 'last_attempt_at' => $now]);

        return $file;
    }

    /** Newest backups first: [['name','path','size','time']] */
    public function files(int $limit = 10): array
    {
        $folder = rtrim((string) $this->settings()['folder'], '\\/');
        $paths = glob($folder . DIRECTORY_SEPARATOR . self::FILE_PREFIX . '*.sqlite') ?: [];
        rsort($paths);

        return array_map(fn ($p) => [
            'name' => basename($p),
            'path' => $p,
            'size' => (int) @filesize($p),
            'time' => (int) @filemtime($p),
        ], array_slice($paths, 0, $limit));
    }

    /** Keep the newest $keep backups made by MediPOS; other files in the folder are never touched. */
    private function prune(string $folder, int $keep): void
    {
        $paths = glob($folder . DIRECTORY_SEPARATOR . self::FILE_PREFIX . '*.sqlite') ?: [];
        rsort($paths);
        foreach (array_slice($paths, $keep) as $old) {
            @unlink($old);
        }
    }
}
