<?php

namespace App\Http\Controllers\Payment;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * The pretend gateway's checkout page (PAYMENT_GATEWAY=fake, local only):
 * pay as if with GCash, Maya, QR Ph or a card, or fail, or go back.
 */
class FakeCheckoutController extends Controller
{
    public const METHODS = ['gcash' => 'GCash', 'paymaya' => 'Maya', 'qrph' => 'QR Ph', 'card' => 'Card'];

    public function show(string $checkout)
    {
        $payment = Payment::where('checkout_id', $checkout)->firstOrFail();
        $payment->load(['booking.facility', 'booking.court', 'series.facility', 'series.court']);
        $action = fn (string $action) => URL::temporarySignedRoute('payments.fake-checkout.act', now()->addHour(), ['checkout' => $checkout, 'action' => $action]);

        return response()->view('payments.fake-checkout', [
            'payment' => $payment,
            'facility' => $payment->booking?->facility ?? $payment->series?->facility,
            'court' => $payment->booking?->court ?? $payment->series?->court,
            'weeks' => $payment->series_id ? $payment->bookings()->where('status', 'pending')->count() : null,
            'methods' => collect(self::METHODS)->mapWithKeys(fn (string $label, string $key) => [$key => ['label' => $label, 'url' => $action($key)]]),
            'failUrl' => $action('fail'),
            'cancelUrl' => $action('cancel'),
        ]);
    }

    public function act(string $checkout, string $action, PaymentService $paymentService)
    {
        $payment = Payment::where('checkout_id', $checkout)->firstOrFail();
        $back = fn (string $result) => redirect()->to(URL::signedRoute('payments.return', ['payment' => $payment->id, 'result' => $result]));

        if ($action === 'cancel') {
            return $back('cancelled');
        }

        if ($action === 'fail' || $payment->status !== PaymentStatus::Pending) {
            return response()->view('payments.fake-checkout-failed', [
                'message' => $action === 'fail' ? 'The payment was declined (test).' : 'This checkout is closed: its time to pay ran out.',
                'retryUrl' => URL::temporarySignedRoute('payments.fake-checkout', now()->addHour(), ['checkout' => $checkout]),
                'cancelUrl' => URL::signedRoute('payments.return', ['payment' => $payment->id, 'result' => 'cancelled']),
            ]);
        }

        abort_unless(array_key_exists($action, self::METHODS), 404);

        $paymentService->markPaid($payment, 'fake_pay_' . Str::lower(Str::random(12)), $action, ['test' => true]);

        return $back('paid');
    }
}
