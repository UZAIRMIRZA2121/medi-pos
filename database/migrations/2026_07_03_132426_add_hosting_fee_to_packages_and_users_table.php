<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->decimal('hosting_fee', 10, 2)->default(0)->after('price');
            $table->enum('hosting_fee_type', ['none', 'mandatory', 'optional'])->default('none')->after('hosting_fee');
        });

        Schema::table('payment_requests', function (Blueprint $table) {
            $table->boolean('includes_hosting')->default(false)->after('package_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->decimal('yearly_hosting_fee', 10, 2)->default(0)->after('package_id');
            $table->date('hosting_due_date')->nullable()->after('yearly_hosting_fee');
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn(['hosting_fee', 'hosting_fee_type']);
        });

        Schema::table('payment_requests', function (Blueprint $table) {
            $table->dropColumn('includes_hosting');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['yearly_hosting_fee', 'hosting_due_date']);
        });
    }
};
