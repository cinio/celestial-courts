<?php

namespace Tests\Feature\Payment;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Enums\StaffPermission;
use App\Models\Booking;
use App\Models\Court;
use App\Models\Payment;
use App\Payments\FakeGateway;
use App\Payments\PaymentGateway;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\BuildsBookableCourts;
use Tests\Concerns\PaysOnline;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use BuildsBookableCourts;
    use PaysOnline;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->freezeLocalTime();
    }

    private function hold(Court $court, string $start = '10:00', string $end = '11:00'): Booking
    {
        return Booking::findOrFail($this->postJson('/api/bookings', $this->holdPayload($court, $start, $end))->assertCreated()->json('data.id'));
    }

    public function test_checkout_pays_and_sends_the_customer_back_to_the_app(): void
    {
        $this->actingAsCustomer();
        $booking = $this->hold($this->bookableCourt());

        $response = $this->postJson("/api/bookings/{$booking->id}/pay", ['return_url' => 'celestialcourts://payment-return'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.amount', '300.00');
        $payment = Payment::findOrFail($response->json('data.id'));
        $this->assertStringContainsString('/checkout/fake/', $response->json('data.checkout_url'));

        // Asking again reopens the same checkout.
        $this->postJson("/api/bookings/{$booking->id}/pay")->assertCreated()->assertJsonPath('data.id', $payment->id);

        $this->get($response->json('data.checkout_url'))->assertOk()->assertSee('₱300.00')->assertSee('Pay with GCash');

        $this->completeCheckout($payment, 'qrph')
            ->assertRedirect(URL::signedRoute('payments.return', ['payment' => $payment->id, 'result' => 'paid']));
        $this->get(URL::signedRoute('payments.return', ['payment' => $payment->id, 'result' => 'paid']))
            ->assertRedirect("celestialcourts://payment-return?payment={$payment->id}&result=paid");

        $this->postJson("/api/payments/{$payment->id}/refresh")
            ->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.method', 'qrph')
            ->assertJsonMissingPath('data.checkout_url');
        $this->assertSame(BookingStatus::Confirmed, $booking->refresh()->status);
    }

    public function test_a_failed_or_abandoned_checkout_leaves_the_booking_to_pay(): void
    {
        $this->actingAsCustomer();
        $booking = $this->hold($this->bookableCourt());
        $payment = Payment::findOrFail($this->postJson("/api/bookings/{$booking->id}/pay")->json('data.id'));

        $this->completeCheckout($payment, 'fail')->assertOk()->assertSee('Payment didn');
        $this->completeCheckout($payment, 'cancel')->assertRedirect();
        $this->get(URL::signedRoute('payments.return', ['payment' => $payment->id, 'result' => 'cancelled']))
            ->assertOk()
            ->assertSee('Payment not finished');

        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);
        $this->assertSame(BookingStatus::Pending, $booking->refresh()->status);
    }

    public function test_only_the_customer_pays_and_only_to_their_own_app(): void
    {
        $court = $this->bookableCourt();
        $this->actingAsCustomer();
        $booking = $this->hold($court);

        $this->postJson("/api/bookings/{$booking->id}/pay", ['return_url' => 'https://evil.example/steal'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('return_url');
        $this->postJson("/api/bookings/{$booking->id}/pay", ['return_url' => 'http://localhost:8082/payment-return'])->assertCreated();
        $payment = Payment::firstOrFail();

        $this->actingAsCustomer();
        $this->postJson("/api/bookings/{$booking->id}/pay")->assertForbidden();
        $this->getJson("/api/payments/{$payment->id}")->assertNotFound();

        $this->actingAsUser($court->facility->owner);
        $this->postJson("/api/bookings/{$booking->id}/pay")->assertForbidden();

        // The return page only works with its signature.
        $this->get("/payments/{$payment->id}/return?result=paid")->assertForbidden();
    }

    public function test_running_out_of_time_closes_the_checkout(): void
    {
        $this->actingAsCustomer();
        $booking = $this->hold($this->bookableCourt());
        $payment = Payment::findOrFail($this->postJson("/api/bookings/{$booking->id}/pay")->json('data.id'));

        $this->travel(16)->minutes();
        $this->artisan('bookings:expire-holds')->assertSuccessful();

        $this->assertSame(BookingStatus::Expired, $booking->refresh()->status);
        $this->assertSame(PaymentStatus::Expired, $payment->refresh()->status);
        $this->completeCheckout($payment)->assertOk()->assertSee('time to pay ran out');
        $this->assertSame(BookingStatus::Expired, $booking->refresh()->status);
    }

    public function test_money_that_arrives_too_late_is_refunded(): void
    {
        // The gateway can't close a checkout the customer is paying on right now.
        $this->app->instance(PaymentGateway::class, new class extends FakeGateway
        {
            public function expireCheckout(string $checkoutId): bool
            {
                return false;
            }
        });

        $this->actingAsCustomer();
        $booking = $this->hold($this->bookableCourt());
        $payment = Payment::findOrFail($this->postJson("/api/bookings/{$booking->id}/pay")->json('data.id'));

        $this->travel(16)->minutes();
        app(BookingService::class)->expireIfLapsed($booking);
        $this->assertSame(PaymentStatus::Pending, $payment->refresh()->status);

        $this->completeCheckout($payment)->assertRedirect();

        $payment->refresh();
        $this->assertSame(PaymentStatus::Refunded, $payment->status);
        $this->assertSame('300.00', $payment->refunded_amount);
        $this->assertSame(BookingStatus::Expired, $booking->refresh()->status);
        $this->assertDatabaseHas('payment_transactions', ['payment_id' => $payment->id, 'type' => 'refund', 'status' => 'succeeded', 'amount' => 300]);
    }

    public function test_cancelling_refunds_what_the_rules_allow(): void
    {
        $court = $this->bookableCourt();
        $this->actingAsCustomer();
        $early = $this->hold($court, '10:00', '11:00');
        $earlyPayment = $this->payOnline($early->id);
        $late = $this->hold($court, '12:00', '14:00');
        $latePayment = $this->payOnline($late->id);

        // More than 24 hours ahead: all of it.
        $this->postJson("/api/bookings/{$early->id}/cancel")->assertOk();
        $this->assertSame(PaymentStatus::Refunded, $earlyPayment->refresh()->status);

        // 13 hours ahead (between 2 and 24): half.
        $this->freezeLocalTime('2030-06-09 23:00');
        $this->postJson("/api/bookings/{$late->id}/cancel")->assertOk()->assertJsonPath('data.refund_percentage', 50);
        $latePayment->refresh();
        $this->assertSame(PaymentStatus::PartiallyRefunded, $latePayment->status);
        $this->assertSame('300.00', $latePayment->refunded_amount);

        $this->getJson("/api/payments/{$latePayment->id}")
            ->assertOk()
            ->assertJsonPath('data.status_label', 'Partly refunded')
            ->assertJsonPath('data.refunds.0.amount', '300.00');
    }

    public function test_a_facility_cancelling_a_paid_week_refunds_that_week(): void
    {
        $court = $this->bookableCourt();
        $this->actingAsCustomer();
        $seriesId = $this->postJson('/api/booking-series', [
            'court_id' => $court->id,
            'start_at' => self::NEXT_MONDAY . ' 17:00',
            'end_at' => self::NEXT_MONDAY . ' 18:00',
            'weeks' => 3,
        ])->assertCreated()->json('data.series.id');
        $payment = $this->payOnline($seriesId, series: true);
        $this->assertSame('900.00', $payment->amount);

        $week = Booking::where('series_id', $seriesId)->orderBy('start_at')->skip(1)->firstOrFail();
        $this->actingAsUser($court->facility->owner);
        $this->postJson("/api/bookings/{$week->id}/cancel", ['reason' => 'Court repairs'])->assertOk();

        $payment->refresh();
        $this->assertSame(PaymentStatus::PartiallyRefunded, $payment->status);
        $this->assertSame('300.00', $payment->refunded_amount);
    }

    public function test_staff_take_payment_at_the_desk_instead(): void
    {
        $court = $this->bookableCourt();
        $this->actingAsCustomer();
        $booking = $this->hold($court);
        $online = Payment::findOrFail($this->postJson("/api/bookings/{$booking->id}/pay")->json('data.id'));

        $this->actingAsStaffAt($court->facility, StaffPermission::ManageBookings);
        $this->postJson("/api/bookings/{$booking->id}/confirm")
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.payment.at_the_desk', true)
            ->assertJsonPath('data.payment.method', 'cash');
        $this->assertSame(PaymentStatus::Expired, $online->refresh()->status);

        // Cash is refunded at the desk, not through the gateway.
        $this->postJson("/api/bookings/{$booking->id}/cancel")->assertOk();
        $this->assertDatabaseMissing('payment_transactions', ['type' => 'refund']);
    }
}
