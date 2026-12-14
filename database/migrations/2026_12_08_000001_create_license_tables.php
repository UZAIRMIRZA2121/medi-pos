<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cloud-side tables for online license re-validation (unused on clients),
     * and wider columns for settings encrypted with the license runtime key.
     */
    public function up(): void
    {
        Schema::create('license_revocations', function (Blueprint $table) {
            $table->id();
            $table->string('customer_code', 64)->index();
            $table->string('license_id', 64)->nullable()->index();
            $table->string('reason')->nullable();
            $table->timestamp('restored_at')->nullable();
            $table->timestamps();
        });

        Schema::create('license_checkins', function (Blueprint $table) {
            $table->id();
            $table->string('license_id', 64);
            $table->string('machine_id', 64);
            $table->string('customer_code', 64)->index();
            $table->unsignedBigInteger('store_user_id')->nullable();
            $table->string('ip', 64)->nullable();
            $table->string('app_version', 32)->nullable();
            $table->unsignedInteger('hits')->default(0);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->unique(['license_id', 'machine_id']);
        });

        // Encrypted values are longer than the plaintext.
        Schema::table('print_settings', function (Blueprint $table) {
            $table->text('name')->nullable()->change();
        });
        Schema::table('business_settings', function (Blueprint $table) {
            $table->text('fbr_token')->nullable()->change();
            $table->text('whatsapp_access_token')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_checkins');
        Schema::dropIfExists('license_revocations');
    }
};
