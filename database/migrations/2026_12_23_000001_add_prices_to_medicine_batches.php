<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every batch keeps its own prices, and every sale line remembers which batches it came from.
 * Only tables that are NOT part of cloud sync are touched: sync copies whole rows, so a new
 * column on medicines / sale_items would break it against a server without this migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicine_batches', function (Blueprint $table) {
            // null = batch from before this update; filled from the medicine on first use.
            $table->decimal('purchase_price', 10, 2)->nullable();
            $table->decimal('sale_price', 10, 2)->nullable();
            $table->decimal('pack_purchase_price', 10, 2)->nullable();
            $table->decimal('pack_sale_price', 10, 2)->nullable();
            $table->unsignedBigInteger('purchase_order_item_id')->nullable()->index();
        });

        Schema::create('sale_item_batches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sale_item_id')->index();
            $table->unsignedBigInteger('medicine_batch_id')->index();
            $table->integer('quantity');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_item_batches');
        Schema::table('medicine_batches', function (Blueprint $table) {
            $table->dropIndex(['purchase_order_item_id']);
        });
        Schema::table('medicine_batches', function (Blueprint $table) {
            $table->dropColumn(['purchase_price', 'sale_price', 'pack_purchase_price', 'pack_sale_price', 'purchase_order_item_id']);
        });
    }
};
