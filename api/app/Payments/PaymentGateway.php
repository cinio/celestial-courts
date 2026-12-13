<?php

namespace App\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;

/**
 * An online payment provider with a hosted checkout page. Amounts are in
 * pesos here; gateways convert to their own units.
 */
interface PaymentGateway
{
    /** Stored on payments.provider, e.g. "paymongo". */
    public function name(): string;

    /**
     * Start a checkout for $payment.
     *
     * @param  list<array{name: string, description: string, amount: float}>  $lineItems
     * @return array{id: string, url: string}
     */
    public function createCheckout(Payment $payment, array $lineItems, string $description, string $successUrl, string $cancelUrl): array;

    /**
     * Ask the gateway whether the checkout was paid (for when the customer
     * comes back before, or without, a webhook). Null when not paid.
     *
     * @return array{payment_id: string, method: ?string, payload: array}|null
     */
    public function paidCheckout(string $checkoutId): ?array;

    /** Close the checkout so it can no longer be paid. False when the gateway refused (e.g. a payment is in progress). */
    public function expireCheckout(string $checkoutId): bool;

    /**
     * Refund part or all of a paid payment.
     *
     * @return array{id: ?string, status: string, payload: array}  status: processing | succeeded | failed
     */
    public function refund(Payment $payment, float $amount, string $reason): array;

    /**
     * Verify and read a webhook call. Null when the signature is wrong.
     * Otherwise: the event type, and what it is about.
     *
     * @return array{type: string, checkout_id: ?string, payment_id: ?string, method: ?string, refund_id: ?string, refund_status: ?string, payload: array}|null
     */
    public function parseWebhook(Request $request): ?array;
}
