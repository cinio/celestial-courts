<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Online payments (Phase 5). A payment pays for one booking, or for every
 * week of a weekly booking at once (series_id). The customer pays on the
 * gateway's hosted checkout page (checkout_id / checkout_url); refunds and
 * the gateway's messages are kept as payment_transactions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('booking_id')->nullable()->change();
            $table->foreignId('series_id')->nullable()->after('booking_id')->constrained('booking_series')->restrictOnDelete();
            $table->string('checkout_id')->nullable()->after('provider_payment_id')->index();
            $table->text('checkout_url')->nullable()->after('checkout_id');
            $table->string('return_url', 500)->nullable()->after('checkout_url');
            $table->decimal('refunded_amount', 10, 2)->default(0)->after('amount');
            $table->timestamp('expired_at')->nullable()->after('paid_at');
        });

        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->timestamp('processed_at')->nullable()->after('payload');
        });
    }

    public function down(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropColumn('processed_at');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('series_id');
            $table->dropColumn(['checkout_id', 'checkout_url', 'return_url', 'refunded_amount', 'expired_at']);
            $table->foreignId('booking_id')->nullable(false)->change();
        });
    }
};
