<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Payable\Exceptions\CashierNotMigrated;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('customers')) {
            throw CashierNotMigrated::missingTable('customers');
        }

        if (Schema::hasColumn('customers', 'pending_checkout_id')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table) {
            $table->string('pending_checkout_id')->nullable()->after('email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('customers') || ! Schema::hasColumn('customers', 'pending_checkout_id')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('pending_checkout_id');
        });
    }
};
