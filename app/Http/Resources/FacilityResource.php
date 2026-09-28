<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FacilityResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'address' => $this->address,
            'city' => $this->city,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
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

            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
