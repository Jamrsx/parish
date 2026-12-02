<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: down payment terms set when a service is booked.
 * The booking is cancelled automatically if the down payment is not paid by the due time.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('manage_requests')) {
            return;
        }

        Schema::table('manage_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('manage_requests', 'downpayment_amount')) {
                $table->decimal('downpayment_amount', 10, 2)->nullable()->after('amount_paid');
            }
            if (!Schema::hasColumn('manage_requests', 'downpayment_due_at')) {
                $table->dateTime('downpayment_due_at')->nullable()->after('downpayment_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('manage_requests', function (Blueprint $table) {
            foreach (['downpayment_due_at', 'downpayment_amount'] as $column) {
                if (Schema::hasColumn('manage_requests', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
