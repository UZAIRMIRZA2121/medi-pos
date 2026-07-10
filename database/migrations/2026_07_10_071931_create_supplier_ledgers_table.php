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
        Schema::create('supplier_ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->string('type'); // purchase, payment, opening_balance
            $table->string('reference_id')->nullable(); // order_number or payment id
            $table->decimal('debit', 10, 2)->default(0); // amount paid to supplier
            $table->decimal('credit', 10, 2)->default(0); // amount owed to supplier (purchases)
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
        Schema::dropIfExists('supplier_ledgers');
    }
};
