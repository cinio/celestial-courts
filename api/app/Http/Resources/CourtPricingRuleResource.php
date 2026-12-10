<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\CourtPricingRule
 */
class CourtPricingRuleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'court_id' => $this->court_id,
            'name' => $this->name,
            'day_of_week' => $this->day_of_week,
            'start_time' => FacilityOperatingHourResource::time($this->start_time),
            'end_time' => FacilityOperatingHourResource::time($this->end_time),
            // Money as a string ("350.00") so it never picks up float rounding.
            'price' => $this->price,
            'currency' => $this->currency,
            'effective_from' => $this->effective_from?->toDateString(),
            'effective_until' => $this->effective_until?->toDateString(),
            'is_active' => (bool) $this->is_active,
        ];
    }
}
