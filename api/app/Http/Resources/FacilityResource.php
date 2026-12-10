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

            // ?mine=1 only: { role: owner|staff, permissions: [slugs] }.
            'membership' => $this->whenHas('membership'),
            // Search with a time range only: courts free for the whole range.
            'available_courts' => $this->whenHas('available_courts'),
            // Search with lat/lng only.
            'distance_km' => $this->whenHas('distance_km'),
            // Search results and detail: lowest/highest hourly price, or null.
            'price_range' => $this->whenHas('price_range'),
            // Detail only.
            'sports' => $this->whenHas('sports', fn () => SportResource::collection($this->sports)),
            'cancellation_policy' => $this->whenLoaded(
                'defaultCancellationPolicy',
                fn () => $this->defaultCancellationPolicy ? new CancellationPolicyResource($this->defaultCancellationPolicy) : null,
            ),

            // Search results and ?mine=1: the primary image, or null.
            'cover_image' => $this->whenLoaded(
                'coverImage',
                fn () => $this->coverImage ? new FacilityImageResource($this->coverImage) : null,
            ),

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
