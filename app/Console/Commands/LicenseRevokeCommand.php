<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Cloud-side (live server) license administration.
 *   php artisan license:cloud revoke CUSTOMER_CODE [--license=ID] [--reason="..."]
 *   php artisan license:cloud restore CUSTOMER_CODE [--license=ID]
 *   php artisan license:cloud list [CUSTOMER_CODE]
 *
 * Revoking a customer code blocks every license of that customer issued up
 * to now; licenses issued later are not affected.
 */
class LicenseRevokeCommand extends Command
{
    protected $signature = 'license:cloud {action : revoke|restore|list} {customer_code?} {--license= : one license_id only} {--reason= : message shown to the client}';

    protected $description = 'Revoke / restore client licenses and list check-ins (run on the live server)';

    public function handle()
    {
        $code = $this->argument('customer_code') ? strtoupper($this->argument('customer_code')) : null;
        $licenseId = $this->option('license') ?: null;

        switch ($this->argument('action')) {
            case 'revoke':
                if (!$code) {
                    $this->error('customer_code is required.');

                    return 1;
                }
                DB::table('license_revocations')->insert(array(
                    'customer_code' => $code,
                    'license_id' => $licenseId,
                    'reason' => $this->option('reason'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ));
                $this->info("Revoked {$code}" . ($licenseId ? " (license {$licenseId})" : ' (all licenses issued until now)') . '. Clients lock at their next online check.');

                return 0;
            case 'restore':
                if (!$code) {
                    $this->error('customer_code is required.');

                    return 1;
                }
                $query = DB::table('license_revocations')->where('customer_code', $code)->whereNull('restored_at');
                if ($licenseId) {
                    $query->where('license_id', $licenseId);
                }
                $count = $query->update(array('restored_at' => now(), 'updated_at' => now()));
                $this->info("Restored {$count} revocation(s) for {$code}.");

                return 0;
            case 'list':
                $query = DB::table('license_checkins')->orderByDesc('last_seen_at');
                if ($code) {
                    $query->where('customer_code', $code);
                }
                $rows = $query->limit(200)->get()->map(function ($r) {
                    return array($r->customer_code, $r->license_id, $r->machine_id, $r->ip, $r->app_version, $r->hits, $r->last_seen_at);
                })->all();
                $this->table(array('Customer', 'License', 'Machine', 'IP', 'Version', 'Hits', 'Last seen'), $rows);
                $this->line('Tip: the same customer code on more than one machine id means the install was copied.');

                return 0;
        }
        $this->error('Unknown action.');

        return 1;
    }
}
