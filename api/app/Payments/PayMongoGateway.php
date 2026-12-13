<?php

namespace App\Payments;

use App\Models\Payment;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * PayMongo hosted checkout (https://docs.paymongo.com). Amounts are sent in
 * centavos. Checkout sessions never expire on their own, so we expire them
 * when the booking's time to pay runs out.
 */
class PayMongoGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'paymongo';
    }

    public function createCheckout(Payment $payment, array $lineItems, string $description, string $successUrl, string $cancelUrl): array
    {
        $response = $this->client()->post('/v2/checkout_sessions', ['data' => ['attributes' => [
            'line_items' => array_map(fn (array $item) => [
                'name' => $item['name'],
                'description' => $item['description'],
                'amount' => $this->centavos($item['amount']),
                'currency' => 'PHP',
                'quantity' => 1,
            ], $lineItems),
            'payment_method_types' => config('payments.paymongo.payment_methods'),
            'description' => $description,
            'reference_number' => 'CC-PAY-' . $payment->id,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'send_email_receipt' => true,
            'show_line_items' => true,
            'show_description' => true,
            'metadata' => ['payment_id' => (string) $payment->id],
        ]]]);

        if (!$response->successful()) {
            Log::warning('PayMongo checkout failed', ['status' => $response->status(), 'body' => $response->json()]);

            throw new RuntimeException('The payment page could not be opened. Please try again.');
        }

        return ['id' => $response->json('data.id'), 'url' => $response->json('data.attributes.checkout_url')];
    }

    public function paidCheckout(string $checkoutId): ?array
    {
        $response = $this->client()->get("/v1/checkout_sessions/{$checkoutId}");

        if (!$response->successful()) {
            return null;
        }

        return $this->paidFromSession((array) $response->json('data'));
    }

    public function expireCheckout(string $checkoutId): bool
    {
        return $this->client()->post("/v1/checkout_sessions/{$checkoutId}/expire")->successful();
    }

    public function refund(Payment $payment, float $amount, string $reason): array
    {
        // QR Ph refunds have their own host, and finish when the customer claims them.
        $base = $payment->payment_method === 'qrph' ? config('payments.paymongo.qrph_refunds_url') : null;

        try {
            $response = $this->client($base)->post('/v1/refunds', ['data' => ['attributes' => [
                'amount' => $this->centavos($amount),
                'payment_id' => $payment->provider_payment_id,
                'reason' => 'others',
                'notes' => mb_substr($reason, 0, 255),
            ]]]);
        } catch (Throwable $e) {
            return ['id' => null, 'status' => 'failed', 'payload' => ['error' => $e->getMessage()]];
        }

        if (!$response->successful()) {
            return ['id' => null, 'status' => 'failed', 'payload' => (array) $response->json()];
        }

        $status = (string) $response->json('data.attributes.status', 'processing');

        return [
            'id' => $response->json('data.id'),
            'status' => in_array($status, ['succeeded', 'failed'], true) ? $status : 'processing',
            'payload' => (array) $response->json('data'),
        ];
    }

    public function parseWebhook(Request $request): ?array
    {
        if (!$this->signatureIsValid($request)) {
            return null;
        }

        $event = (array) $request->json('data.attributes', []);
        $type = (string) ($event['type'] ?? '');
        $resource = (array) ($event['data'] ?? []);
        $attributes = (array) ($resource['attributes'] ?? []);

        $parsed = [
            'type' => $type,
            'checkout_id' => null,
            'payment_id' => null,
            'method' => null,
            'refund_id' => null,
            'refund_status' => null,
            'payload' => $event,
        ];

        if ($type === 'checkout_session.payment.paid') {
            $paid = $this->paidFromSession($resource);
            $parsed['checkout_id'] = $resource['id'] ?? null;
            $parsed['payment_id'] = $paid['payment_id'] ?? null;
            $parsed['method'] = $paid['method'] ?? null;
        } elseif (str_starts_with($type, 'payment.refund')) {
            $parsed['refund_id'] = $resource['id'] ?? null;
            $parsed['refund_status'] = $attributes['status'] ?? null;
        }

        return $parsed;
    }

    /**
     * PayMongo signs "<t>.<raw body>" with HMAC-SHA256 and sends
     * "Paymongo-Signature: t=<t>,te=<test signature>,li=<live signature>".
     */
    private function signatureIsValid(Request $request): bool
    {
        $secret = (string) config('payments.paymongo.webhook_secret');
        $header = (string) $request->header('Paymongo-Signature');

        if ($secret === '' || $header === '') {
            return false;
        }

        $parts = [];
        foreach (explode(',', $header) as $pair) {
            [$key, $value] = array_pad(explode('=', trim($pair), 2), 2, '');
            $parts[$key] = $value;
        }

        if (!isset($parts['t'])) {
            return false;
        }

        $expected = hash_hmac('sha256', $parts['t'] . '.' . $request->getContent(), $secret);
        $livemode = (bool) $request->json('data.attributes.livemode', false);
        $given = $livemode ? ($parts['li'] ?? '') : ($parts['te'] ?? '');

        return $given !== '' && hash_equals($expected, $given);
    }

    /**
     * @return array{payment_id: string, method: ?string, payload: array}|null
     */
    private function paidFromSession(array $session): ?array
    {
        foreach ((array) ($session['attributes']['payments'] ?? []) as $payment) {
            if (($payment['attributes']['status'] ?? null) === 'paid') {
                return [
                    'payment_id' => (string) $payment['id'],
                    'method' => $payment['attributes']['source']['type'] ?? $session['attributes']['payment_method_used'] ?? null,
                    'payload' => $payment,
                ];
            }
        }

        return null;
    }

    private function client(?string $baseUrl = null): PendingRequest
    {
        $key = (string) config('payments.paymongo.secret_key');

        if ($key === '') {
            throw new RuntimeException('PayMongo is not set up: add PAYMONGO_SECRET_KEY to the API .env.');
        }

        return Http::baseUrl($baseUrl ?? config('payments.paymongo.url'))
            ->withBasicAuth($key, '')
            ->acceptJson()
            ->asJson()
            ->timeout(15);
    }

    private function centavos(float $amount): int
    {
        return (int) round($amount * 100);
    }
}
