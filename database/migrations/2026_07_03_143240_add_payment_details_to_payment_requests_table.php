<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_requests', function (Blueprint $table) {
            $table->string('payment_method')->nullable()->after('payment_proof');
            $table->string('sender_bank_name')->nullable()->after('payment_method');
            $table->string('sender_account_name')->nullable()->after('sender_bank_name');
            $table->string('sender_account_number')->nullable()->after('sender_account_name');
        });
    }

    public function down(): void
    {
        Schema::table('payment_requests', function (Blueprint $table) {
            $table->dropColumn([
                'payment_method',
                'sender_bank_name',
                'sender_account_name',
                'sender_account_number'
            ]);
        });
    }
};
