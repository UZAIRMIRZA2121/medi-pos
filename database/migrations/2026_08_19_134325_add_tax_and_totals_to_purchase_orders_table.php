<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->decimal('sales_tax_amount', 10, 2)->default(0)->after('total_amount');
            $table->decimal('withholding_tax_amount', 10, 2)->default(0)->after('sales_tax_amount');
            $table->decimal('discount_amount', 10, 2)->default(0)->after('withholding_tax_amount');
            $table->decimal('net_total', 10, 2)->default(0)->after('discount_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn(['sales_tax_amount', 'withholding_tax_amount', 'discount_amount', 'net_total']);
        });
    }
};
