<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'booking_reference' => $this->booking_reference,

            'user_id' => $this->user_id,
            'facility_id' => $this->facility_id,
            'court_id' => $this->court_id,

            'booking_date' => $this->booking_date,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,

            'status' => $this->status,

            'subtotal' => $this->subtotal,
            'discount_amount' => $this->discount_amount,
            'total_amount' => $this->total_amount,

            'notes' => $this->notes,

            'user' => new UserResource(
                $this->whenLoaded('user'),
            ),

            'facility' => new FacilityResource(
                $this->whenLoaded('facility'),
            ),

            'court' => new CourtResource(
                $this->whenLoaded('court'),
            ),

            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
