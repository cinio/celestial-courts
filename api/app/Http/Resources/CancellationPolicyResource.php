<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\CancellationPolicy
 */
class CancellationPolicyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'facility_id' => $this->facility_id,
            'name' => $this->name,
            'description' => $this->description,
            'is_default' => (bool) $this->is_default,
            'is_active' => (bool) $this->is_active,
            'rules' => $this->whenLoaded('rules', fn () => $this->rules->map(fn ($rule) => [
                'hours_before_booking' => $rule->hours_before_booking,
                'refund_percentage' => (float) $rule->refund_percentage,
            ])->values()),
        ];
    }
}
