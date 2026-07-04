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
        Schema::table('business_settings', function (Blueprint $table) {
            $table->boolean('fbr_enabled')->default(false);
            $table->string('fbr_pos_id')->nullable();
            $table->string('fbr_token')->nullable();
            $table->string('fbr_mode')->default('sandbox');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->string('fbr_invoice_number')->nullable();
            $table->string('fbr_status')->nullable();
            $table->text('fbr_error_message')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('business_settings', function (Blueprint $table) {
            $table->dropColumn(['fbr_enabled', 'fbr_pos_id', 'fbr_token', 'fbr_mode']);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['fbr_invoice_number', 'fbr_status', 'fbr_error_message']);
        });
    }
};
