<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

foreach(\App\Models\Shift::all() as $s) {
    echo $s->id . '|status:' . $s->status . '|staff:' . $s->staff_id . "\n";
}
