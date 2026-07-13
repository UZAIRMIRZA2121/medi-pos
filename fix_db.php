<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

\App\Models\SupplierLedger::whereNull('shift_id')->where('id', '>', 16)->update(['shift_id' => 18]);
echo "Fixed DB";
