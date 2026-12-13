<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\BookingSeries;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Payments\PaymentGateway;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Online payments. A customer's booking (or every week of a weekly booking)
 * is pending until it is paid on the gateway's checkout page; payment
 * confirms it. If the money arrives after the time to pay ran out, it is
 * refunded in full. Cancelling a paid booking refunds what the
 * cancellation rules allow.
 */
class PaymentService
{
    /** payments.provider for money taken at the facility's desk. */
    public const AT_THE_DESK = 'desk';

    public function __construct(
        private readonly PaymentGateway $gateway,
    ) {
    }

    /**
     * Open (or reopen) the checkout for one booking.
     */
    public function startForBooking(Booking $booking, User $customer, ?string $returnUrl): Payment
    {
        if ($booking->series_id) {
            throw ValidationException::withMessages(['booking' => ['This is one week of a weekly booking: pay for the weekly booking instead.']]);
        }

        return $this->start(collect([$booking]), $customer, $returnUrl, ['booking_id' => $booking->id]);
    }

    /**
     * Open (or reopen) one checkout for every week of a weekly booking.
     */
    public function startForSeries(BookingSeries $series, User $customer, ?string $returnUrl): Payment
    {
        $weeks = $series->bookings()->where('status', BookingStatus::Pending->value)->get();

        return $this->start($weeks, $customer, $returnUrl, ['series_id' => $series->id]);
    }

    /**
     * When the customer is back from the checkout page: ask the gateway
     * whether it was paid (in case its webhook has not arrived).
     */
    public function refresh(Payment $payment): Payment
    {
        if ($payment->status === PaymentStatus::Pending && $payment->checkout_id) {
            try {
                $paid = $this->gateway->paidCheckout($payment->checkout_id);
            } catch (RuntimeException $e) {
                Log::warning('Could not check a payment', ['payment' => $payment->id, 'error' => $e->getMessage()]);
                $paid = null;
            }

            if ($paid) {
                $this->markPaid($payment, $paid['payment_id'], $paid['method'], $paid['payload']);
            }
        }

        return $payment->refresh();
    }

    /**
     * The gateway took the money: confirm the bookings. Safe to call more
     * than once (webhook and return page may both report it). Bookings that
     * can no longer be confirmed (their time to pay ran out, or they were
     * cancelled) are refunded.
     */
    public function markPaid(Payment $payment, string $providerPaymentId, ?string $method, array $payload = []): Payment
    {
        $toRefund = DB::transaction(function () use ($payment, $providerPaymentId, $method, $payload) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->status->isPaid()) {
                return 0.0;
            }

            $payment->update([
                'status' => PaymentStatus::Paid,
                'provider_payment_id' => $providerPaymentId,
                'payment_method' => $method,
                'paid_at' => now(),
            ]);

            $payment->transactions()->create([
                'transaction_id' => $providerPaymentId,
                'type' => PaymentTransaction::PAYMENT,
                'status' => 'paid',
                'amount' => $payment->amount,
                'payload' => $payload,
                'processed_at' => now(),
            ]);

            // Whatever this money did not confirm (time ran out, cancelled,
            // or paid at the desk meanwhile) goes back.
            $confirmed = 0.0;

            foreach ($payment->bookings() as $booking) {
                if ($booking->status === BookingStatus::Pending) {
                    $booking->update([
                        'status' => BookingStatus::Confirmed,
                        'confirmed_at' => now(),
                        'hold_expires_at' => null,
                    ]);
                    $confirmed += (float) $booking->total_amount;
                }
            }

            return round(max(0, (float) $payment->amount - $confirmed), 2);
        });

        $payment->refresh();

        if ($toRefund > 0) {
            $this->refund($payment, $toRefund, 'The time to pay ran out before the payment arrived.');
        }

        return $payment->refresh();
    }

    /**
     * The booking's time to pay ran out, or it was cancelled before it was
     * paid: close its checkout so it can't be paid any more.
     */
    public function closeUnpaid(Booking $booking): void
    {
        $payment = $booking->currentPayment();

        if (!$payment || $payment->status !== PaymentStatus::Pending) {
            return;
        }

        // A weekly booking's checkout stays open while any week still waits.
        if ($payment->series_id && $payment->bookings()->contains(fn (Booking $week) => $week->status === BookingStatus::Pending)) {
            return;
        }

        try {
            $closed = !$payment->checkout_id || $this->gateway->expireCheckout($payment->checkout_id);
        } catch (RuntimeException) {
            $closed = false;
        }

        // Not closed (the customer may be paying right now): left pending; if
        // the money arrives, markPaid refunds it.
        if ($closed) {
            $payment->update(['status' => PaymentStatus::Expired, 'expired_at' => now()]);
        }
    }

    /**
     * Staff took the money at the desk: record it as cash, and close the
     * booking's online checkout (if the customer pays it anyway, markPaid
     * refunds them).
     */
    public function paidAtDesk(Booking $booking): Payment
    {
        $online = $booking->series_id
            ? Payment::where('series_id', $booking->series_id)->where('status', PaymentStatus::Pending->value)->first()
            : Payment::where('booking_id', $booking->id)->where('status', PaymentStatus::Pending->value)->first();

        if ($online) {
            if ($online->checkout_id) {
                rescue(fn () => $this->gateway->expireCheckout($online->checkout_id), report: false);
            }
            $online->update(['status' => PaymentStatus::Expired, 'expired_at' => now()]);
        }

        return Payment::create([
            'booking_id' => $booking->id,
            'user_id' => $booking->user_id,
            'amount' => $booking->total_amount,
            'currency' => $booking->currency ?? 'PHP',
            'payment_method' => 'cash',
            'status' => PaymentStatus::Paid,
            'provider' => self::AT_THE_DESK,
            'paid_at' => now(),
        ]);
    }

    /**
     * A paid booking was cancelled: refund its share at $percentage. Cash
     * taken at the desk is refunded there, not here.
     */
    public function refundCancelled(Booking $booking, float $percentage): void
    {
        $payment = $booking->currentPayment();

        if (!$payment || !$payment->status->isPaid() || $payment->provider === self::AT_THE_DESK || $percentage <= 0) {
            return;
        }

        $amount = round((float) $booking->total_amount * $percentage / 100, 2);
        $this->refund($payment, min($amount, $payment->refundable()), "Cancelled {$booking->booking_number} ({$percentage}% refund)");
    }

    /**
     * The gateway reported a refund's outcome (e.g. a QR Ph refund was claimed).
     */
    public function refundUpdated(string $refundId, string $status): void
    {
        $transaction = PaymentTransaction::where('type', PaymentTransaction::REFUND)->where('transaction_id', $refundId)->first();

        if (!$transaction || $transaction->status === $status) {
            return;
        }

        DB::transaction(function () use ($transaction, $status) {
            $transaction->update(['status' => $status, 'processed_at' => now()]);

            // Counted as refunded when asked for; a failed one is owed again.
            if ($status === 'failed') {
                $payment = $transaction->payment;
                $payment->update(['refunded_amount' => max(0, (float) $payment->refunded_amount - (float) $transaction->amount)]);
                $this->syncRefundStatus($payment);
            }
        });
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     */
    private function start(Collection $bookings, User $customer, ?string $returnUrl, array $owner): Payment
    {
        $bookings = new EloquentCollection($bookings->filter(fn (Booking $booking) => $booking->status === BookingStatus::Pending)->values()->all());

        if ($bookings->isEmpty() || $bookings->contains(fn (Booking $booking) => !$booking->holdIsActive())) {
            throw ValidationException::withMessages(['booking' => [$bookings->isEmpty()
                ? 'There is nothing left to pay for.'
                : 'The time to pay has run out. Please book again.']]);
        }

        $amount = round($bookings->sum(fn (Booking $booking) => (float) $booking->total_amount), 2);
        $existing = Payment::where($owner)->where('status', PaymentStatus::Pending->value)->latest('id')->first();

        // Reopen the same checkout when nothing changed.
        if ($existing && $existing->checkout_url && (float) $existing->amount === $amount) {
            if ($returnUrl && $returnUrl !== $existing->return_url) {
                $existing->update(['return_url' => $returnUrl]);
            }

            return $existing;
        }

        if ($existing) {
            if ($existing->checkout_id) {
                rescue(fn () => $this->gateway->expireCheckout($existing->checkout_id), report: false);
            }
            $existing->update(['status' => PaymentStatus::Expired, 'expired_at' => now()]);
        }

        $payment = Payment::create([
            ...$owner,
            'user_id' => $customer->id,
            'amount' => $amount,
            'currency' => 'PHP',
            'status' => PaymentStatus::Pending,
            'provider' => $this->gateway->name(),
            'return_url' => $returnUrl,
        ]);

        $bookings->loadMissing(['court', 'facility']);
        $first = $bookings->first();
        $description = $bookings->count() > 1
            ? "{$first->facility->name}: {$bookings->count()} weeks on {$first->court->name}"
            : "{$first->facility->name}: {$first->court->name}";

        try {
            $checkout = $this->gateway->createCheckout(
                $payment,
                $bookings->map(fn (Booking $booking) => [
                    'name' => "{$booking->court->name}, " . ActivityLogger::timeRange($booking->start_at, $booking->end_at),
                    'description' => "{$booking->facility->name} · {$booking->booking_number}",
                    'amount' => (float) $booking->total_amount,
                ])->all(),
                $description,
                URL::signedRoute('payments.return', ['payment' => $payment->id, 'result' => 'paid']),
                URL::signedRoute('payments.return', ['payment' => $payment->id, 'result' => 'cancelled']),
            );
        } catch (RuntimeException $e) {
            $payment->update(['status' => PaymentStatus::Failed]);

            throw ValidationException::withMessages(['booking' => [$e->getMessage()]]);
        }

        $payment->update(['checkout_id' => $checkout['id'], 'checkout_url' => $checkout['url']]);

        return $payment;
    }

    private function refund(Payment $payment, float $amount, string $reason): void
    {
        if ($amount <= 0) {
            return;
        }

        $result = $this->gateway->refund($payment, $amount, $reason);

        DB::transaction(function () use ($payment, $amount, $reason, $result) {
            $payment->transactions()->create([
                'transaction_id' => $result['id'],
                'type' => PaymentTransaction::REFUND,
                'status' => $result['status'],
                'amount' => $amount,
                'payload' => ['reason' => $reason, 'gateway' => $result['payload']],
                'processed_at' => now(),
            ]);

            if ($result['status'] !== 'failed') {
                $payment->update(['refunded_amount' => round((float) $payment->refunded_amount + $amount, 2)]);
                $this->syncRefundStatus($payment);
            }
        });

        if ($result['status'] === 'failed') {
            Log::warning('Refund failed; refund it from the gateway dashboard', ['payment' => $payment->id, 'amount' => $amount, 'result' => $result['payload']]);
        }
    }

    private function syncRefundStatus(Payment $payment): void
    {
        $refunded = (float) $payment->refunded_amount;

        $payment->update(['status' => match (true) {
            $refunded <= 0 => PaymentStatus::Paid,
            $refunded >= (float) $payment->amount => PaymentStatus::Refunded,
            default => PaymentStatus::PartiallyRefunded,
        }]);
    }
}
