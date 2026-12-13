<?php

namespace App\Http\Controllers;

use App\Services\Backup\MysqlDumpImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;

class BackupController extends Controller
{
    public function download()
    {
        if (config('database.default') === 'sqlite') {
            $dbPath = config('database.connections.sqlite.database');
            if (File::exists($dbPath)) {
                $filename = "backup_medipos_" . date('Y-m-d_H-i-s') . ".sqlite";
                $storagePath = storage_path('app/' . $filename);
                File::copy($dbPath, $storagePath);
                return Response::download($storagePath)->deleteFileAfterSend(true);
            }
            return back()->with('error', 'Could not find SQLite database.');
        }

        $dbName = config('database.connections.mysql.database');
        $dbUser = config('database.connections.mysql.username');
        $dbPass = config('database.connections.mysql.password');

        // Path to mysqldump in typical XAMPP setup
        $dumpPath = 'c:\xampp\mysql\bin\mysqldump.exe';

        // Include current date and time in the filename as requested
        $filename = "backup_medipos_" . date('Y-m-d_H-i-s') . ".sql";
        $storagePath = storage_path('app/' . $filename);

        // Build the command
        $passArg = $dbPass ? '--password="' . $dbPass . '"' : '';
        $command = sprintf(
            '"%s" --user="%s" %s --host="127.0.0.1" "%s" > "%s"',
            $dumpPath,
            $dbUser,
            $passArg,
            $dbName,
            $storagePath
        );

        // Execute
        exec($command, $output, $returnVar);

        if ($returnVar !== 0) {
            // Try without absolute path just in case it's in env PATH
            $command2 = sprintf(
                'mysqldump --user="%s" %s --host="127.0.0.1" "%s" > "%s"',
                $dbUser,
                $passArg,
                $dbName,
                $storagePath
            );
            exec($command2, $output, $returnVar);
        }

        if (File::exists($storagePath)) {
            return Response::download($storagePath)->deleteFileAfterSend(true);
        }

        return back()->with('error', 'Could not create backup. Make sure mysqldump is installed and accessible.');
    }

    public function restore(Request $request)
    {
        $request->validate([
            'backup_file' => 'required|file|mimetypes:text/plain,application/sql,text/x-sql,application/x-sqlite3,application/vnd.sqlite3,application/octet-stream|mimes:sql,txt,sqlite,db'
        ]);

        if (config('database.default') === 'sqlite') {
            [$ok, $message] = $this->restoreIntoSqlite($request->file('backup_file')->getRealPath());

            return back()->with($ok ? 'success' : 'error', $message);
        }

        $dbName = config('database.connections.mysql.database');
        $dbUser = config('database.connections.mysql.username');
        $dbPass = config('database.connections.mysql.password');

        $file = $request->file('backup_file');
        $originalPath = $file->getRealPath();
        
        // Create a sync version of the SQL file
        $syncPath = storage_path('app/temp_sync_' . time() . '.sql');
        $in = fopen($originalPath, 'r');
        $out = fopen($syncPath, 'w');

        while (($line = fgets($in)) !== false) {
            // Skip DROP TABLE to preserve existing tables
            if (str_starts_with($line, 'DROP TABLE')) {
                continue;
            }
            // Ensure CREATE TABLE doesn't fail if table exists
            if (str_starts_with($line, 'CREATE TABLE')) {
                $line = str_replace('CREATE TABLE', 'CREATE TABLE IF NOT EXISTS', $line);
            }
            // Use REPLACE INTO to overwrite existing primary keys (restoring soft deletes) and add new records
            if (str_starts_with($line, 'INSERT INTO')) {
                $line = str_replace('INSERT INTO', 'REPLACE INTO', $line);
            }
            fwrite($out, $line);
        }
        fclose($in);
        fclose($out);

        // Ensure path uses forward slashes to prevent MySQL escaping issues in -e "source ..."
        $filePath = str_replace('\\', '/', $syncPath);

        // Path to mysql in typical XAMPP setup
        $mysqlPath = 'c:\xampp\mysql\bin\mysql.exe';
        $passArg = $dbPass ? '--password="' . $dbPass . '"' : '';

        // Using -e "source ..." avoids cmd.exe input redirection (<) bugs on Windows
        $command = sprintf(
            '"%s" --user="%s" %s --host="127.0.0.1" "%s" -e "source %s"',
            $mysqlPath,
            $dbUser,
            $passArg,
            $dbName,
            $filePath
        );

        exec($command, $output, $returnVar);

        if ($returnVar !== 0) {
            $command2 = sprintf(
                'mysql --user="%s" %s --host="127.0.0.1" "%s" -e "source %s"',
                $dbUser,
                $passArg,
                $dbName,
                $filePath
            );
            exec($command2, $output, $returnVar);
        }

        // Clean up temporary sync file
        if (file_exists($syncPath)) {
            unlink($syncPath);
        }

        if ($returnVar === 0) {
            return back()->with('success', 'Database synced successfully! Existing records were kept and new records were added.');
        }

        return back()->with('error', 'Could not sync backup. Make sure mysql is installed and accessible.');
    }

    /**
     * Restore from the login page, without an account. Only for a desktop
     * (SQLite) install that has no users yet, e.g. a new PC that takes over an
     * old XAMPP client's .sql backup. Once anyone can log in, restoring needs
     * Settings -> Backup, so nobody can overwrite a shop's data from the login page.
     */
    public static function offlineRestoreAllowed(): bool
    {
        if (config('database.default') !== 'sqlite') {
            return false;
        }
        try {
            return ! \App\Models\User::query()->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function restoreOffline(Request $request)
    {
        abort_unless(self::offlineRestoreAllowed(), 403);

        $request->validate([
            'backup_file' => 'required|file|mimetypes:text/plain,application/sql,text/x-sql,application/x-sqlite3,application/vnd.sqlite3,application/octet-stream|mimes:sql,txt,sqlite,db'
        ]);

        [$ok, $message] = $this->restoreIntoSqlite($request->file('backup_file')->getRealPath());

        return $ok
            ? redirect('/login')->with('status', $message . ' You can now log in with your old account.')
            : redirect('/login')->withErrors(['email' => $message]);
    }

    /**
     * Desktop (SQLite) restore:
     *  - a .sqlite backup of this app replaces the whole database;
     *  - a MySQL .sql backup (XAMPP / phpMyAdmin / live server) is imported:
     *    existing records stay, records with the same id are replaced.
     *
     * @return array{0: bool, 1: string}
     */
    private function restoreIntoSqlite(string $path): array
    {
        if ($this->isSqliteFile($path)) {
            File::copy($path, config('database.connections.sqlite.database'));

            return [true, 'Database restored successfully! Existing records were replaced.'];
        }
        if (! MysqlDumpImporter::looksLikeSqlDump($path)) {
            return [false, 'This file is not a MediPOS backup (.sqlite) or a MySQL backup (.sql).'];
        }

        @set_time_limit(0);
        try {
            $report = (new MysqlDumpImporter())->import($path);
        } catch (\Throwable $e) {
            Log::error('SQL backup import failed: ' . $e->getMessage());

            return [false, 'Backup could not be restored, nothing was changed. ' . $e->getMessage()];
        }

        $message = sprintf(
            'Backup imported: %s records in %d tables. Existing records were kept, records with the same ID were replaced.',
            number_format($report['rows']),
            count($report['tables'])
        );
        if ($report['skipped_columns']) {
            $message .= ' Skipped old columns: ' . implode(', ', array_map(
                fn ($table, $columns) => $table . ' (' . implode(', ', array_keys($columns)) . ')',
                array_keys($report['skipped_columns']),
                $report['skipped_columns']
            )) . '.';
        }

        return [true, $message];
    }

    /** A real SQLite database file starts with this 16-byte header. */
    private function isSqliteFile(string $path): bool
    {
        $handle = @fopen($path, 'rb');
        if (! $handle) {
            return false;
        }
        $header = fread($handle, 16);
        fclose($handle);

        return $header === "SQLite format 3\0";
    }
}
