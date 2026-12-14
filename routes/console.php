<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

Schedule::command('sync:run')->everyMinute()->withoutOverlapping();

if (config('database.default') === 'sqlite') {
    // Desktop app: backup every N hours as chosen in Store Settings -> Backup
    // (checked every minute while MediPOS is open).
    Schedule::command('medipos:auto-backup')->everyMinute()->withoutOverlapping();
} else {
    // Live server (MySQL): nightly zip backups.
    Schedule::command('backup:clean')->dailyAt('01:30');
    Schedule::command('backup:run')->dailyAt('02:00')->withoutOverlapping();
}
