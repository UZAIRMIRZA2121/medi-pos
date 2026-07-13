<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$tables = Illuminate\Support\Facades\Schema::getTables();
$schema = [];
foreach ($tables as $t) {
    $name = $t['name'];
    $columns = Illuminate\Support\Facades\Schema::getColumnListing($name);
    $schema[$name] = $columns;
}
file_put_contents('schema.json', json_encode($schema, JSON_PRETTY_PRINT));
