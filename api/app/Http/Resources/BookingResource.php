<?php

namespace App\Http\Resources;

use App\Support\LocalTime;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Booking
 */
class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'booking_number' => $this->booking_number,
            // Set when this is one week of a weekly booking.
            'series_id' => $this->series_id,
            'status' => $this->status->value,

            'facility' => $this->whenLoaded('facility', fn () => ['id' => $this->facility->id, 'name' => $this->facility->name]),
            'court' => $this->whenLoaded('court', fn () => [
                'id' => $this->court->id,
                'name' => $this->court->name,
                'sport' => $this->court->relationLoaded('sport') ? $this->court->sport?->name : null,
            ]),

            // Facility-local wall-clock times.
            'start_at' => $this->start_at->format(LocalTime::FORMAT),
            'end_at' => $this->end_at->format(LocalTime::FORMAT),

            // Rebuilt so the key order is stable (MySQL JSON columns reorder keys).
            'price_breakdown' => collect($this->price_breakdown ?? [])->map(fn (array $slot) => [
                'start_at' => $slot['start_at'],
                'end_at' => $slot['end_at'],
                'price' => $slot['price'],
            ])->all(),
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'total_amount' => $this->total_amount,
            'currency' => $this->currency,
            // Online payment (or cash at the desk), null when there is none yet.
            'payment' => $this->paymentSummary(),

            // Pending only: pay before this instant (ISO 8601, UTC), or it is let go.
            'hold_expires_at' => $this->hold_expires_at?->toISOString(),

            'customer' => $this->user_id
                ? $this->whenLoaded('user', fn () => [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                    'phone' => $this->user->phone,
                ])
                : ['id' => null, 'name' => $this->guest_name, 'email' => null, 'phone' => $this->guest_phone],
            'booked_by_staff' => $this->booked_by !== null,

            // The rules copied when the booking was made; these decide the refund.
            'cancellation_rules' => collect($this->cancellation_rules ?? [])->map(fn (array $rule) => [
                'hours_before_booking' => $rule['hours_before_booking'],
                'refund_percentage' => $rule['refund_percentage'],
            ])->all(),
            'confirmed_at' => $this->confirmed_at?->toISOString(),
            'checked_in_at' => $this->whenLoaded('checkin', fn () => $this->checkin?->checked_in_at?->toISOString()),
            'cancelled_at' => $this->cancelled_at?->toISOString(),
            'cancellation_reason' => $this->cancellation_reason,
            'refund_percentage' => $this->refund_percentage !== null ? (float) $this->refund_percentage : null,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }

    /**
     * @return array{id: int, status: string, status_label: string, method: ?string, at_the_desk: bool, amount: string, refunded_amount: string, for_weekly_booking: bool}|null
     */
    private function paymentSummary(): ?array
    {
        $payment = $this->resource->currentPayment();

        if (!$payment) {
            return null;
        }

        return [
            'id' => $payment->id,
            'status' => $payment->status->value,
            'status_label' => $payment->status->label(),
            'method' => $payment->payment_method,
            'at_the_desk' => $payment->provider === PaymentService::AT_THE_DESK,
            'amount' => $payment->amount,
            'refunded_amount' => $payment->refunded_amount,
            // Paid together with the other weeks of a weekly booking.
            'for_weekly_booking' => $payment->series_id !== null,
        ];
    }
}
