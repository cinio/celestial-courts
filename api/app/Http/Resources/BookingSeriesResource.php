<?php

namespace App\Http\Resources;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingSeriesResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $bookings = $this->relationLoaded('bookings') ? $this->bookings : $this->bookings()->get();
        $now = now();
        $live = $bookings->filter(fn (Booking $b) => in_array($b->status, [BookingStatus::Confirmed, BookingStatus::CheckedIn], true));
        $upcoming = $live->filter(fn (Booking $b) => $b->hoursUntilStart() > 0);

        return [
            'id' => $this->id,
            'status' => $this->status,
            'facility' => $this->whenLoaded('facility', fn () => ['id' => $this->facility->id, 'name' => $this->facility->name]),
            'court' => $this->whenLoaded('court', fn () => ['id' => $this->court->id, 'name' => $this->court->name]),
            'day_of_week' => $this->day_of_week,
            'start_time' => substr((string) $this->start_time, 0, 5),
            'end_time' => substr((string) $this->end_time, 0, 5),
            'starts_on' => $this->starts_on?->toDateString(),
            'weeks' => $this->weeks,
            'booked_weeks' => $bookings->whereNotIn('status', [BookingStatus::Cancelled, BookingStatus::Expired])->count(),
            'upcoming_weeks' => $upcoming->count(),
            'next_start_at' => $upcoming->sortBy('start_at')->first()?->start_at?->format('Y-m-d H:i'),
            // Each week is paid at the venue on the day.
            'per_week_total' => $live->first()?->total_amount ?? $bookings->first()?->total_amount,
            // Every week is paid upfront, online, in one payment.
            'awaiting_payment' => $bookings->contains(fn (Booking $b) => $b->status === BookingStatus::Pending),
            'pay_by' => $bookings->where('status', BookingStatus::Pending)->min('hold_expires_at')?->toISOString(),
            'total_amount' => number_format((float) $bookings->whereIn('status', [BookingStatus::Pending, BookingStatus::Confirmed, BookingStatus::CheckedIn, BookingStatus::Completed, BookingStatus::NoShow])->sum('total_amount'), 2, '.', ''),
            'payment' => $this->latestPayment ? new PaymentResource($this->latestPayment) : null,
            'notes' => $this->notes,
            'cancelled_at' => $this->cancelled_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'bookings' => BookingResource::collection($this->whenLoaded('bookings')),
        ];
    }
}
