<?php

namespace App\Console\Commands;

use App\Services\Backup\MysqlDumpImporter;
use Illuminate\Console\Command;

/**
 * Brings the data of a MySQL .sql backup (old XAMPP install, phpMyAdmin export)
 * into the SQLite database of a desktop install:
 *
 *   C:\MediPOS\php\php.exe C:\MediPOS\artisan medipos:import-sql D:\backup.sql
 */
class ImportSqlBackup extends Command
{
    protected $signature = 'medipos:import-sql {file : Path of the .sql backup}';

    protected $description = 'Import the data of a MySQL .sql backup into this SQLite (desktop) database';

    public function handle(): int
    {
        $file = (string) $this->argument('file');
        if (!is_file($file)) {
            $this->error("File not found: {$file}");

            return self::FAILURE;
        }
        if (!MysqlDumpImporter::looksLikeSqlDump($file)) {
            $this->error('This does not look like a .sql backup (no CREATE TABLE / INSERT INTO found).');

            return self::FAILURE;
        }

        $started = microtime(true);
        try {
            $report = (new MysqlDumpImporter())->import($file);
        } catch (\Throwable $e) {
            $this->error('Import failed, nothing was changed: ' . $e->getMessage());

            return self::FAILURE;
        }

        $rows = array();
        foreach ($report['tables'] as $table => $count) {
            $rows[] = array($table, $count);
        }
        $this->table(array('Table', 'Rows'), $rows);
        foreach ($report['skipped_tables'] as $table => $count) {
            $this->line("Skipped table {$table} ({$count} rows): not part of this install's data.");
        }
        foreach ($report['skipped_columns'] as $table => $columns) {
            $this->warn("Skipped columns in {$table}: " . implode(', ', array_keys($columns)) . ' (not in this version).');
        }
        $this->info(sprintf('Imported %d rows in %.1f s.', $report['rows'], microtime(true) - $started));

        return self::SUCCESS;
    }
}
