<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$tables = ['categories', 'suppliers', 'customers', 'medicines', 'shifts', 'sales', 'sale_items', 'expenses', 'purchase_orders', 'purchase_order_items', 'staff', 'business_settings', 'print_settings', 'customer_ledgers', 'supplier_ledgers', 'customer_payments', 'medicine_returns', 'sale_refunds'];

foreach ($tables as $t) {
    if (!Illuminate\Support\Facades\Schema::hasTable($t)) {
        echo "Table missing: $t\n";
        continue;
    }
    $columns = Illuminate\Support\Facades\Schema::getColumnListing($t);
    $hasSync = in_array('last_synced_at', $columns);
    $hasUser = in_array('user_id', $columns);
    $hasStore = in_array('store_id', $columns);
    
    echo "Table: str_pad($t, 25) | Sync: ".($hasSync?'Yes':'No ')." | UserID: ".($hasUser?'Yes':'No ')." | StoreID: ".($hasStore?'Yes':'No ')."\n";
}
