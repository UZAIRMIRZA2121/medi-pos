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
        Schema::create('customer_ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->string('type'); // sale, payment, refund, opening_balance
            $table->string('reference_id')->nullable(); // invoice_number or payment_id
            $table->decimal('debit', 10, 2)->default(0); // amount charged
            $table->decimal('credit', 10, 2)->default(0); // amount paid
            $table->decimal('balance', 10, 2)->default(0); // running balance
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_ledgers');
    }
};
