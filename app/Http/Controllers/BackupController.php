<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\File;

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
            $dbPath = config('database.connections.sqlite.database');
            $file = $request->file('backup_file');
            if (! $this->isSqliteFile($file->getRealPath())) {
                return back()->with('error', 'This is not a MediPOS SQLite backup (.sqlite). MySQL .sql backups cannot be restored here.');
            }
            File::copy($file->getRealPath(), $dbPath);
            return back()->with('success', 'Database restored successfully! Existing records were replaced.');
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

    public function restoreOffline(Request $request)
    {
        $request->validate([
            'backup_file' => 'required|file|mimetypes:text/plain,application/sql,text/x-sql,application/x-sqlite3,application/vnd.sqlite3,application/octet-stream|mimes:sql,txt,sqlite,db'
        ]);

        if (config('database.default') === 'sqlite') {
            $dbPath = config('database.connections.sqlite.database');
            $file = $request->file('backup_file');
            if (! $this->isSqliteFile($file->getRealPath())) {
                return redirect('/login')->withErrors(['email' => 'This is not a MediPOS SQLite backup (.sqlite). MySQL .sql backups cannot be restored here.']);
            }
            File::copy($file->getRealPath(), $dbPath);
            return redirect('/login')->with('status', 'Database restored successfully! You can now login.');
        }

        $dbName = config('database.connections.mysql.database');
        $dbUser = config('database.connections.mysql.username');
        $dbPass = config('database.connections.mysql.password');

        $file = $request->file('backup_file');
        // Ensure path uses forward slashes to prevent MySQL escaping issues in -e "source ..."
        $filePath = str_replace('\\', '/', $file->getRealPath());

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

        if ($returnVar === 0) {
            return redirect('/login')->with('status', 'Database restored successfully! You can now login.');
        }

        return redirect('/login')->withErrors(['email' => 'Could not restore backup. Make sure mysql is installed and accessible.']);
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
