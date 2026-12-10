<?php

namespace App\Http\Resources;

use App\Support\LocalTime;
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
            'payment' => 'pay_at_venue',

            // Pending only: confirm before this instant (ISO 8601, UTC).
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
}
