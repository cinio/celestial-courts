<?php

namespace App\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * A pretend gateway for local development and tests: its "checkout page" is
 * served by this API (FakeCheckoutController), where you choose to pay or
 * to fail. Refunds succeed at once. Never enabled in production.
 */
class FakeGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fake';
    }

    public function createCheckout(Payment $payment, array $lineItems, string $description, string $successUrl, string $cancelUrl): array
    {
        $id = 'fake_cs_' . Str::lower(Str::random(16));

        return [
            'id' => $id,
            'url' => URL::temporarySignedRoute('payments.fake-checkout', now()->addDay(), ['checkout' => $id]),
        ];
    }

    /** The fake page records the payment itself, so there is nothing more to ask. */
    public function paidCheckout(string $checkoutId): ?array
    {
        return null;
    }

    public function expireCheckout(string $checkoutId): bool
    {
        return true;
    }

    public function refund(Payment $payment, float $amount, string $reason): array
    {
        return ['id' => 'fake_ref_' . Str::lower(Str::random(12)), 'status' => 'succeeded', 'payload' => ['amount' => $amount, 'reason' => $reason]];
    }

    public function parseWebhook(Request $request): ?array
    {
        return null;
    }
}
