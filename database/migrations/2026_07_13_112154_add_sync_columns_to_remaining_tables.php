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
        $tables = ['customer_payments', 'medicine_returns', 'sale_refunds'];
        foreach ($tables as $tableName) {
            if (!Schema::hasColumn($tableName, 'last_synced_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->timestamp('last_synced_at')->nullable();
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = ['customer_payments', 'medicine_returns', 'sale_refunds'];
        foreach ($tables as $tableName) {
            if (Schema::hasColumn($tableName, 'last_synced_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('last_synced_at');
                });
            }
        }
    }
};
