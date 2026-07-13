<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

\App\Models\Wallet::create(['name' => 'Owner Personal Wallet', 'balance' => 0]);
\App\Models\Wallet::create(['name' => 'Bank Account', 'balance' => 0]);
echo "Wallets seeded";
