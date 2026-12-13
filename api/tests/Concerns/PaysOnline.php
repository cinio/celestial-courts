<?php

namespace Tests\Concerns;

use App\Models\Payment;
use Illuminate\Support\Facades\URL;

/**
 * Pay through the fake gateway's checkout page, as a customer would.
 */
trait PaysOnline
{
    /**
     * Open the checkout for a booking (or with $series, a weekly booking)
     * and pay it with $method. Returns the payment.
     */
    protected function payOnline(int $id, bool $series = false, string $method = 'gcash'): Payment
    {
        $url = $series ? "/api/booking-series/{$id}/pay" : "/api/bookings/{$id}/pay";
        $paymentId = $this->postJson($url, ['return_url' => 'celestialcourts://payment-return'])
            ->assertCreated()
            ->json('data.id');

        $this->completeCheckout(Payment::findOrFail($paymentId), $method);

        return Payment::findOrFail($paymentId);
    }

    /** Press a button on the fake checkout page: a method, "fail" or "cancel". */
    protected function completeCheckout(Payment $payment, string $action = 'gcash'): \Illuminate\Testing\TestResponse
    {
        return $this->get(URL::temporarySignedRoute('payments.fake-checkout.act', now()->addHour(), [
            'checkout' => $payment->checkout_id,
            'action' => $action,
        ]));
    }
}
