<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SyncDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sync:run {--user= : The ID of the specific user to sync}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync the local database with the live cloud server';

    /**
     * Execute the console command.
     */
    public function handle()
    {
     
        $this->info("Starting sync process...");

        $license = app(\App\Services\License\LicenseManager::class);
        if ($license->enforced() && !$license->status()->ok()) {
            $this->error('License is not valid: ' . $license->status()->message() . ' Sync skipped.');
            return 1;
        }
        // Online license re-validation piggybacks on every sync.
        $license->checkOnline(false);

        // Determine if there is internet
        if (!$this->checkInternet()) {
            $this->error("No internet connection detected. Skipping sync.");
            return;
        }

        $apiUrl = config('app.cloud_api_url', 'http://127.0.0.1:8000/api');
        
        $specificUserId = $this->option('user');

        if ($specificUserId) {
            $owners = \App\Models\User::where('id', $specificUserId)->where('type', 'store')->get();
        } else {
            $owners = \App\Models\User::whereNull('parent_id')->where('type', 'store')->get();
        }

        if ($owners->isEmpty()) {
            // Fallback just in case
            $first = \App\Models\User::where('type', 'store')->first();
            if ($first) {
                $owners = collect([$first]);
            } else {
                $this->error("No local user found. Cannot sync.");
                return;
            }
        }

        $tables = ['categories', 'suppliers', 'customers', 'medicines', 'shifts', 'sales', 'sale_items', 'expenses', 'purchase_orders', 'purchase_order_items', 'staff', 'business_settings', 'print_settings', 'customer_ledgers', 'supplier_ledgers', 'customer_payments', 'medicine_returns', 'sale_refunds'];

        foreach ($owners as $owner) {
            $userId = $owner->id;
            $this->info("==========================================");
            $this->info("SYNCING FOR USER ID: {$userId} ({$owner->email})");
            $this->info("==========================================");

        // ==========================================
        // 1. PUSH LOCAL CHANGES TO CLOUD
        // ==========================================
        $this->info("Pushing local changes for user_id {$userId}...");
        $payload = [];

        foreach ($tables as $table) {
            $query = DB::table($table)
                ->where(function($q) use ($table) {
                    $q->whereNull($table . '.last_synced_at')
                      ->orWhereColumn($table . '.updated_at', '>', $table . '.last_synced_at');
                });

            // Scope to current user to prevent cross-user data bleeding
            if (in_array($table, ['categories', 'medicines', 'suppliers', 'customers', 'shifts', 'sales', 'purchase_orders', 'staff', 'business_settings', 'print_settings', 'medicine_returns'])) {
                $query->where($table . '.user_id', $userId);
            } elseif ($table === 'expenses') {
                $query->where($table . '.store_id', $userId);
            } elseif ($table === 'sale_items') {
                $query->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                      ->where('sales.user_id', $userId)
                      ->select('sale_items.*');
            } elseif ($table === 'purchase_order_items') {
                $query->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
                      ->where('purchase_orders.user_id', $userId)
                      ->select('purchase_order_items.*');
            } elseif ($table === 'sale_refunds') {
                $query->join('sales', 'sales.id', '=', 'sale_refunds.sale_id')
                      ->where('sales.user_id', $userId)
                      ->select('sale_refunds.*');
            } elseif ($table === 'customer_ledgers') {
                $query->join('customers', 'customers.id', '=', 'customer_ledgers.customer_id')
                      ->where('customers.user_id', $userId)
                      ->select('customer_ledgers.*');
            } elseif ($table === 'supplier_ledgers') {
                $query->join('suppliers', 'suppliers.id', '=', 'supplier_ledgers.supplier_id')
                      ->where('suppliers.user_id', $userId)
                      ->select('supplier_ledgers.*');
            } elseif ($table === 'customer_payments') {
                $query->join('customers', 'customers.id', '=', 'customer_payments.customer_id')
                      ->where('customers.user_id', $userId)
                      ->select('customer_payments.*');
            }

            $records = $query->get();
            // Protected settings go to the cloud as plaintext; rows that cannot
            // be decrypted on this machine are never sent.
            $records = $records->map(function ($row) use ($table) {
                return \App\Services\License\SettingsVault::exportRow($table, $row);
            })->filter()->values();
            if ($records->isNotEmpty()) {
                $payload[$table] = $records;
            }
        }

        if (!empty($payload)) {
            try {
                $response = Http::post($apiUrl . '/sync/push', [
                    'payload' => $payload,
                    'user_id' => $userId
                ]);
                
                if ($response->successful()) {
                    $this->info("Push successful. Updating local sync timestamps...");
                    $now = now();
                    foreach ($payload as $table => $records) {
                        $ids = collect($records)->pluck('id')->toArray();
                        DB::table($table)->whereIn('id', $ids)->update(['last_synced_at' => $now]);
                    }
                } else {
                    $msg = $response->json('message') ?? 'Unknown Error';
                    $this->error("Cloud API returned an error during push: " . $msg);
                    if ($specificUserId) {
                        return 1;
                    } else {
                        continue;
                    }
                }
            } catch (\Exception $e) {
                $this->error("Failed to connect to Cloud API for pushing: " . $e->getMessage());
                return 1;
            }
        } else {
            $this->info("No local changes to push.");
        }

        // ==========================================
        // 2. PULL CLOUD CHANGES TO LOCAL
        // ==========================================
        $this->info("Pulling cloud changes...");
        $latestSync = '1970-01-01 00:00:00';
        
        foreach ($tables as $table) {
            $max = null;

            if (in_array($table, ['categories', 'medicines', 'suppliers', 'customers', 'shifts', 'sales', 'purchase_orders', 'staff', 'business_settings', 'print_settings', 'medicine_returns'])) {
                $max = DB::table($table)->where('user_id', $userId)->max('last_synced_at');
            } elseif ($table === 'expenses') {
                $max = DB::table($table)->where('store_id', $userId)->max('last_synced_at');
            } elseif ($table === 'sale_items') {
                $max = DB::table('sale_items')
                         ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                         ->where('sales.user_id', $userId)
                         ->max('sale_items.last_synced_at');
            } elseif ($table === 'purchase_order_items') {
                $max = DB::table('purchase_order_items')
                         ->join('purchase_orders', 'purchase_orders.id', '=', 'purchase_order_items.purchase_order_id')
                         ->where('purchase_orders.user_id', $userId)
                         ->max('purchase_order_items.last_synced_at');
            } elseif ($table === 'sale_refunds') {
                $max = DB::table('sale_refunds')
                         ->join('sales', 'sales.id', '=', 'sale_refunds.sale_id')
                         ->where('sales.user_id', $userId)
                         ->max('sale_refunds.last_synced_at');
            } elseif ($table === 'customer_ledgers') {
                $max = DB::table('customer_ledgers')
                         ->join('customers', 'customers.id', '=', 'customer_ledgers.customer_id')
                         ->where('customers.user_id', $userId)
                         ->max('customer_ledgers.last_synced_at');
            } elseif ($table === 'supplier_ledgers') {
                $max = DB::table('supplier_ledgers')
                         ->join('suppliers', 'suppliers.id', '=', 'supplier_ledgers.supplier_id')
                         ->where('suppliers.user_id', $userId)
                         ->max('supplier_ledgers.last_synced_at');
            } elseif ($table === 'customer_payments') {
                $max = DB::table('customer_payments')
                         ->join('customers', 'customers.id', '=', 'customer_payments.customer_id')
                         ->where('customers.user_id', $userId)
                         ->max('customer_payments.last_synced_at');
            }

            if ($max && $max > $latestSync) {
                $latestSync = $max;
            }
        }

        $this->info("Requesting changes from cloud since: {$latestSync} (User ID: {$userId})");

        try {
            $response = Http::get($apiUrl . '/sync/pull', [
                'last_sync' => $latestSync,
                'user_id' => $userId
            ]);
            
            if ($response->successful()) {
                $data = $response->json();
                $changes = $data['changes'] ?? [];
                
                if (!empty($changes)) {
                    Schema::disableForeignKeyConstraints();
                    DB::beginTransaction();
                    try {
                        
                        foreach ($tables as $table) {
                            if (!isset($changes[$table])) {
                                continue;
                            }
                            $records = $changes[$table];
                            
                            foreach ($records as $record) {
                                // Important: We cast it to array because it comes back as array from JSON
                                $recordArr = (array) $record;
                                $recordArr['last_synced_at'] = now(); // mark as synced
                                $recordArr = \App\Services\License\SettingsVault::importRow($table, $recordArr);

                                if (in_array($table, ['business_settings', 'print_settings'])) {
                                    $exists = DB::table($table)->where('user_id', $recordArr['user_id'])->exists();
                                    unset($recordArr['id']); // Avoid ID conflicts for 1-to-1 tables
                                    if ($exists) {
                                        DB::table($table)->where('user_id', $recordArr['user_id'])->update($recordArr);
                                    } else {
                                        DB::table($table)->insert($recordArr);
                                    }
                                } else {
                                    $exists = DB::table($table)->where('id', $recordArr['id'])->exists();
                                    if ($exists) {
                                        DB::table($table)->where('id', $recordArr['id'])->update($recordArr);
                                    } else {
                                        DB::table($table)->insert($recordArr);
                                    }
                                }
                            }
                        }
                        DB::commit();
                        Schema::enableForeignKeyConstraints();
                        $this->info("Pull applied successfully.");
                    } catch (\Exception $e) {
                        DB::rollBack();
                        Schema::enableForeignKeyConstraints();
                        $this->error("Error applying pulled data: " . $e->getMessage());
                    }
                } else {
                    $this->info("No new changes on the cloud.");
                }
            } else {
                $msg = $response->json('message') ?? 'Unknown Error';
                $this->error("Cloud API returned an error during pull: " . $msg);
                if ($specificUserId) {
                    return 1;
                } else {
                    continue;
                }
            }
        } catch (\Exception $e) {
            $this->error("Failed to connect to Cloud API for pulling: " . $e->getMessage());
            return 1;
        }
        } // End of foreach ($owners as $owner)

        $this->info("Sync completed for all users.");
        return 0;
    }

    /**
     * Check if there is an active internet connection by pinging Google
     */
    private function checkInternet()
    {
        $connected = @fsockopen("www.google.com", 80); 
        if ($connected) {
            fclose($connected);
            return true;
        }
        return false;
    }
}
