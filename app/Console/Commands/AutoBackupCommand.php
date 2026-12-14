<?php

namespace App\Console\Commands;

use App\Services\Backup\AutoBackup;
use Illuminate\Console\Command;

class AutoBackupCommand extends Command
{
    protected $signature = 'medipos:auto-backup {--force : take a backup now, even if it is not due}';

    protected $description = 'Desktop app: write a .sqlite backup when the interval chosen in Store Settings has passed';

    public function handle(AutoBackup $backup): int
    {
        if (!$backup->supported()) {
            $this->line('Automatic backups are only for the desktop (SQLite) app.');

            return self::SUCCESS;
        }
        if (!$this->option('force') && !$backup->due()) {
            return self::SUCCESS;
        }

        try {
            $file = $backup->run();
        } catch (\Throwable $e) {
            report($e);
            $this->error('Backup failed: ' . $e->getMessage());

            return self::FAILURE;
        }
        $this->info("Backup saved: {$file}");

        return self::SUCCESS;
    }
}
