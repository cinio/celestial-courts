<?php

namespace App\Http\Resources;

use App\Support\LocalTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\CourtBlock
 */
class CourtBlockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'court_id' => $this->court_id,
            'start_at' => $this->start_at?->format(LocalTime::FORMAT),
            'end_at' => $this->end_at?->format(LocalTime::FORMAT),
            'reason' => $this->reason,
            'notes' => $this->notes,
            'created_by' => $this->created_by,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
