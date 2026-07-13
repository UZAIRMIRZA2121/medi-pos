<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    echo "Categories: " . count(\App\Models\Category::all()) . "\n";
    echo "Medicines: " . count(\App\Models\Medicine::all()) . "\n";
    echo "Suppliers: " . count(\App\Models\Supplier::all()) . "\n";
    echo "Customers: " . count(\App\Models\Customer::all()) . "\n";
    echo "Sales: " . count(\App\Models\Sale::all()) . "\n";
    
    // Test the specific API endpoint logic
    // Customer apiIndex
    $customers = \App\Models\Customer::orderBy("id", "desc")->get()->append('balance');
    echo "Customer apiIndex OK\n";
    
    // Supplier apiIndex
    $suppliers = \App\Models\Supplier::orderBy("id", "desc")->get()->append('balance');
    echo "Supplier apiIndex OK\n";
    
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n" . $e->getTraceAsString();
}
