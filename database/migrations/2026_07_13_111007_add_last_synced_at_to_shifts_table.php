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
        if (!Schema::hasColumn('shifts', 'last_synced_at')) {
            Schema::table('shifts', function (Blueprint $table) {
                $table->timestamp('last_synced_at')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('shifts', 'last_synced_at')) {
            Schema::table('shifts', function (Blueprint $table) {
                $table->dropColumn('last_synced_at');
            });
        }
    }
};
