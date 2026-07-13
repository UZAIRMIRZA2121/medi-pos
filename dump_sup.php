<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$ledgers = \App\Models\SupplierLedger::orderBy('id', 'desc')->take(10)->get();
foreach($ledgers as $s) {
    echo $s->id . '|' . $s->type . '|debit:' . $s->debit . '|credit:' . $s->credit . '|shift:' . $s->shift_id . '|notes:' . $s->notes . "\n";
}
