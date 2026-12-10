<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Court
 */
class CourtResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'facility_id' => $this->facility_id,
            'sport_id' => $this->sport_id,
            'name' => $this->name,
            'court_number' => $this->court_number,
            'description' => $this->description,
            'image_url' => $this->imageUrl(),
            'is_active' => (bool) $this->is_active,

            'sport' => new SportResource(
                $this->whenLoaded('sport'),
            ),

            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
