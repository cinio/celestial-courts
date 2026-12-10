<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Booking flow (Phase 3):
 * - user_id becomes nullable for walk-in (guest) bookings made by staff
 * - holds expire (hold_expires_at); lifecycle timestamps
 * - the price breakdown and cancellation rules are copied onto the booking
 *   when it is made, so later edits to pricing or policies don't change it
 * - booking_slots: one row per booked hour, unique per court, as a database
 *   backstop against double-booking
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();

            $table->foreignId('booked_by')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->string('guest_name')->nullable()->after('booked_by');
            $table->string('guest_phone', 20)->nullable()->after('guest_name');

            $table->timestamp('hold_expires_at')->nullable()->after('status');
            $table->timestamp('confirmed_at')->nullable()->after('hold_expires_at');
            $table->timestamp('completed_at')->nullable()->after('confirmed_at');

            $table->foreignId('cancelled_by')->nullable()->after('cancelled_at')->constrained('users')->nullOnDelete();
            $table->decimal('refund_percentage', 5, 2)->nullable()->after('cancellation_reason');

            $table->json('price_breakdown')->nullable()->after('total_amount');
            $table->json('cancellation_rules')->nullable()->after('cancellation_policy_id');

            $table->index(['status', 'hold_expires_at']);
        });

        Schema::create('booking_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('court_id')->constrained('courts')->cascadeOnDelete();
            $table->dateTime('start_at');

            $table->unique(['court_id', 'start_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_slots');

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['status', 'hold_expires_at']);
            $table->dropConstrainedForeignId('booked_by');
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn([
                'guest_name', 'guest_phone', 'hold_expires_at', 'confirmed_at', 'completed_at',
                'refund_percentage', 'price_breakdown', 'cancellation_rules',
            ]);
        });
    }
};
