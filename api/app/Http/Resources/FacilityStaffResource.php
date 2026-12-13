<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\FacilityStaff
 */
class FacilityStaffResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'facility_id' => $this->facility_id,
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
                'username' => $this->user->username,
                'phone' => $this->user->phone,
            ]),
            // True when the facility owner created this account (a username login):
            // the owner can then edit its details and reset its password.
            'account_managed' => $this->whenLoaded('user', fn () => $this->user->isManagedBy($this->facility?->owner_id)),
            'position' => $this->position,
            'is_active' => (bool) $this->is_active,
            'permissions' => $this->whenLoaded('permissions', fn () => $this->permissions->pluck('slug')->sort()->values()),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
