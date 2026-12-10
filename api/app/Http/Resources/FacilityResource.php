<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Facility
 */
class FacilityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'owner_id' => $this->owner_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'address' => $this->address,
            'city' => $this->city,
            'province' => $this->province,
            'postal_code' => $this->postal_code,
            'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            'phone' => $this->phone,
            'email' => $this->email,
            'is_active' => (bool) $this->is_active,

            'images' => FacilityImageResource::collection(
                $this->whenLoaded('images'),
            ),

            'amenities' => AmenityResource::collection(
                $this->whenLoaded('amenities'),
            ),

            'courts' => CourtResource::collection(
                $this->whenLoaded('courts'),
            ),

            'operating_hours' => FacilityOperatingHourResource::collection(
                $this->whenLoaded('operatingHours'),
            ),

            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
