<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Additive only: when a booking is approved, other pending requests for the same date and time are
 * cancelled and the parishioner chooses to reschedule or keep it cancelled.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('manage_requests')) {
            return;
        }

        Schema::table('manage_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('manage_requests', 'slot_conflict_at')) {
                // When the request lost its time to another booking
                $table->dateTime('slot_conflict_at')->nullable()->after('cancelled_reason');
            }
            if (!Schema::hasColumn('manage_requests', 'slot_conflict_with')) {
                // The booking that took the time
                $table->unsignedBigInteger('slot_conflict_with')->nullable()->after('slot_conflict_at');
            }
            if (!Schema::hasColumn('manage_requests', 'slot_conflict_choice')) {
                // null = waiting for the parishioner; 'rescheduled' or 'cancelled'
                $table->string('slot_conflict_choice', 20)->nullable()->after('slot_conflict_with');
            }
            if (!Schema::hasColumn('manage_requests', 'resubmitted_at')) {
                // When a bumped request was sent again with a new time (restarts its approval deadline)
                $table->dateTime('resubmitted_at')->nullable()->after('slot_conflict_choice');
            }
        });
    }

    public function down(): void
    {
        Schema::table('manage_requests', function (Blueprint $table) {
            foreach (['resubmitted_at', 'slot_conflict_choice', 'slot_conflict_with', 'slot_conflict_at'] as $column) {
                if (Schema::hasColumn('manage_requests', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
