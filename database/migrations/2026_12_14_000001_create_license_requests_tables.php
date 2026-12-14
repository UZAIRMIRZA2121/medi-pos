<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Live server: license requests sent from client PCs, and every license
     * the server knows about (issued by the admin panel or registered by hand).
     * Unused on client installs.
     */
    public function up(): void
    {
        Schema::create('issued_licenses', function (Blueprint $table) {
            $table->id();
            $table->string('license_id', 64)->unique();
            $table->string('customer_code', 64)->index();
            $table->string('customer_name');
            $table->unsignedBigInteger('store_user_id')->nullable();
            $table->string('machine_id', 64)->index();
            $table->string('signer', 16)->default('online');
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedSmallInteger('grace_days')->default(7);
            $table->unsignedInteger('max_staff')->nullable();
            $table->string('status', 16)->default('active');
            $table->string('revoke_reason')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->longText('license_text')->nullable();
            $table->unsignedBigInteger('issued_by')->nullable();
            $table->timestamps();
        });

        Schema::create('license_requests', function (Blueprint $table) {
            $table->id();
            $table->string('token_hash', 64)->unique();
            $table->string('machine_id', 64)->index();
            $table->string('shop_name');
            $table->string('contact_name')->nullable();
            $table->string('phone', 32);
            $table->string('city', 100)->nullable();
            $table->text('note')->nullable();
            $table->string('app_version', 32)->nullable();
            $table->string('ip', 64)->nullable();
            $table->string('status', 16)->default('pending')->index();
            $table->string('reject_reason')->nullable();
            $table->foreignId('issued_license_id')->nullable()->constrained('issued_licenses')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_requests');
        Schema::dropIfExists('issued_licenses');
    }
};
