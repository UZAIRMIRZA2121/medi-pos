<?php

namespace App\Console\Commands;

use App\Services\License\LicenseManager;
use Illuminate\Console\Command;

/**
 * Client-side license helper.
 *   php artisan license machine-id      show this PC's machine id
 *   php artisan license status          show the license state
 *   php artisan license install FILE    activate a .lic file
 *   php artisan license check-online    ask the cloud now
 */
class LicenseCommand extends Command
{
    protected $signature = 'license {action : machine-id|status|install|check-online} {file? : .lic file for install}';

    protected $description = 'Show the machine id, check or install the MediPOS license';

    public function handle(LicenseManager $manager)
    {
        switch ($this->argument('action')) {
            case 'machine-id':
                $this->line($manager->machineId());

                return 0;
            case 'status':
                $status = $manager->status();
                $payload = $manager->payload();
                $this->line('Machine ID : ' . $manager->machineId());
                $this->line('Enforced   : ' . ($manager->enforced() ? 'yes' : 'no'));
                $this->line('Status     : ' . $status->code . ' - ' . $status->message());
                if ($status->detail !== '') {
                    $this->line('Detail     : ' . $status->detail);
                }
                if ($payload) {
                    $this->line('Customer   : ' . ($payload['customer_name'] ?? '') . ' (' . ($payload['customer_code'] ?? '') . ')');
                    $this->line('Expires    : ' . ($payload['expires_at'] ?? 'never'));
                }

                return $status->ok() ? 0 : 1;
            case 'install':
                $file = (string) $this->argument('file');
                if ($file === '' || !is_file($file)) {
                    $this->error('Give the path of a .lic file.');

                    return 1;
                }
                $status = $manager->install(file_get_contents($file));
                $this->line($status->code . ' - ' . $status->message());

                return $status->ok() ? 0 : 1;
            case 'check-online':
                $this->line($manager->checkOnline(true));

                return 0;
        }
        $this->error('Unknown action.');

        return 1;
    }
}
