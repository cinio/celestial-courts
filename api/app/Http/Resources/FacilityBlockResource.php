<?php

namespace App\Http\Resources;

use App\Support\LocalTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A court block as the facility's day view shows it.
 */
class FacilityBlockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'series_id' => $this->series_id,
            // Blocks left in the series (1 when it stands alone).
            'series_size' => $this->series_size ?? 1,
            'court' => $this->whenLoaded('court', fn () => ['id' => $this->court->id, 'name' => $this->court->name]),
            'start_at' => $this->start_at?->format(LocalTime::FORMAT),
            'end_at' => $this->end_at?->format(LocalTime::FORMAT),
            'reason' => $this->reason,
            'notes' => $this->notes,
            'created_by' => $this->whenLoaded('creator', fn () => $this->creator?->name),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
