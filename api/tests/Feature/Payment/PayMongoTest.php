<?php

namespace Tests\Feature\Payment;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsBookableCourts;
use Tests\TestCase;

class PayMongoTest extends TestCase
{
    use BuildsBookableCourts;
    use RefreshDatabase;

    private const SECRET = 'whsk_test_secret';

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeLocalTime();
        config([
            'payments.gateway' => 'paymongo',
            'payments.paymongo.secret_key' => 'sk_test_key',
            'payments.paymongo.webhook_secret' => self::SECRET,
        ]);
    }

    private function paidSession(string $checkoutId, string $method = 'gcash'): array
    {
        return [
            'id' => $checkoutId,
            'type' => 'checkout_session',
            'attributes' => [
                'status' => 'active',
                'payments' => [['id' => 'pay_123', 'attributes' => ['status' => 'paid', 'source' => ['type' => $method]]]],
            ],
        ];
    }

    private function bookAndOpenCheckout(): array
    {
        Http::fake(['api.paymongo.com/v2/checkout_sessions' => Http::response(['data' => [
            'id' => 'cs_abc',
            'attributes' => ['checkout_url' => 'https://checkout.paymongo.com/cs_abc'],
        ]])]);

        $this->actingAsCustomer();
        $court = $this->bookableCourt();
        $booking = Booking::findOrFail($this->postJson('/api/bookings', $this->holdPayload($court, '10:00', '12:00'))->json('data.id'));
        $response = $this->postJson("/api/bookings/{$booking->id}/pay")->assertCreated();

        return [$booking, Payment::findOrFail($response->json('data.id')), $response];
    }

    private function webhook(array $event, ?string $signature = null)
    {
        $body = json_encode(['data' => ['id' => 'evt_1', 'type' => 'event', 'attributes' => $event]]);
        $t = (string) time();
        $signature ??= 't=' . $t . ',te=' . hash_hmac('sha256', $t . '.' . $body, self::SECRET) . ',li=';

        return $this->call('POST', '/api/webhooks/paymongo', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_PAYMONGO_SIGNATURE' => $signature,
        ], $body);
    }

    public function test_checkout_is_created_in_centavos_with_the_payment_methods(): void
    {
        [$booking, $payment, $response] = $this->bookAndOpenCheckout();

        $response->assertJsonPath('data.checkout_url', 'https://checkout.paymongo.com/cs_abc');
        $this->assertSame('cs_abc', $payment->checkout_id);
        $this->assertSame('paymongo', $payment->provider);

        Http::assertSent(function (Request $request) use ($payment) {
            $attributes = $request['data']['attributes'];

            return $request->url() === 'https://api.paymongo.com/v2/checkout_sessions'
                && $request->hasHeader('Authorization', 'Basic ' . base64_encode('sk_test_key:'))
                && $attributes['line_items'][0]['amount'] === 60000
                && $attributes['line_items'][0]['currency'] === 'PHP'
                && $attributes['payment_method_types'] === ['gcash', 'paymaya', 'qrph', 'card']
                && $attributes['metadata'] === ['payment_id' => (string) $payment->id]
                && str_contains($attributes['success_url'], "/payments/{$payment->id}/return");
        });
    }

    public function test_the_paid_webhook_confirms_the_booking_once(): void
    {
        [$booking, $payment] = $this->bookAndOpenCheckout();
        $event = ['type' => 'checkout_session.payment.paid', 'livemode' => false, 'data' => $this->paidSession('cs_abc')];

        $this->webhook($event)->assertOk();
        $this->webhook($event)->assertOk();

        $payment->refresh();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame('pay_123', $payment->provider_payment_id);
        $this->assertSame('gcash', $payment->payment_method);
        $this->assertSame(1, $payment->transactions()->count());
        $this->assertSame(BookingStatus::Confirmed, $booking->refresh()->status);
    }

    public function test_webhooks_with_a_bad_signature_are_refused(): void
    {
        [$booking, $payment] = $this->bookAndOpenCheckout();
        $event = ['type' => 'checkout_session.payment.paid', 'livemode' => false, 'data' => $this->paidSession('cs_abc')];

        $this->webhook($event, 't=1,te=forged,li=')->assertUnauthorized();
        $this->webhook($event, '')->assertUnauthorized();

        // A live-mode event must carry the live signature.
        $this->webhook([...$event, 'livemode' => true])->assertUnauthorized();

        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
    }

    public function test_coming_back_asks_paymongo_when_the_webhook_is_late(): void
    {
        [$booking, $payment] = $this->bookAndOpenCheckout();
        Http::fake(['api.paymongo.com/v1/checkout_sessions/cs_abc' => Http::response(['data' => $this->paidSession('cs_abc', 'paymaya')])]);

        $this->postJson("/api/payments/{$payment->id}/refresh")
            ->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.method', 'paymaya');
        $this->assertSame(BookingStatus::Confirmed, $booking->refresh()->status);
    }

    public function test_qrph_refunds_use_their_own_host_and_finish_when_claimed(): void
    {
        [$booking, $payment] = $this->bookAndOpenCheckout();
        $this->webhook(['type' => 'checkout_session.payment.paid', 'livemode' => false, 'data' => $this->paidSession('cs_abc', 'qrph')])->assertOk();
        Http::fake(['refunds-api.paymongo.com/v1/refunds' => Http::response(['data' => ['id' => 'ref_9', 'attributes' => ['status' => 'processing']]])]);

        $this->postJson("/api/bookings/{$booking->id}/cancel")->assertOk();

        Http::assertSent(fn (Request $request) => $request->url() === 'https://refunds-api.paymongo.com/v1/refunds'
            && $request['data']['attributes']['amount'] === 60000
            && $request['data']['attributes']['payment_id'] === 'pay_123');
        $this->assertSame(PaymentStatus::Refunded, $payment->refresh()->status);

        // The customer never claimed it: the money is owed again.
        $this->webhook(['type' => 'payment.refund.updated', 'livemode' => false, 'data' => ['id' => 'ref_9', 'attributes' => ['status' => 'failed']]])->assertOk();
        $payment->refresh();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame('0.00', $payment->refunded_amount);
    }
}
