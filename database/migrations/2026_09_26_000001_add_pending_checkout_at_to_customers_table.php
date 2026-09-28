<?php

use BillKit\Exceptions\CashierNotMigrated;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A pending checkout is cleared by a Paddle webhook. When one never
     * arrives the customer would otherwise wait on it forever, so record
     * when the wait began and give it an expiry.
     */
    public function up(): void
    {
        if (! Schema::hasTable('customers')) {
            throw CashierNotMigrated::missingTable('customers');
        }

        if (Schema::hasColumn('customers', 'pending_checkout_at')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table) {
            $table->timestamp('pending_checkout_at')->nullable()->after('pending_checkout_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('customers') || ! Schema::hasColumn('customers', 'pending_checkout_at')) {
            return;
        }

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('pending_checkout_at');
        });
    }
};
