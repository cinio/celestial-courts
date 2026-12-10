<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\FacilityOperatingHour
 */
class FacilityOperatingHourResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'day_of_week' => $this->day_of_week,
            'open_time' => self::time($this->open_time),
            'close_time' => self::time($this->close_time),
            'is_closed' => (bool) $this->is_closed,
        ];
    }

    /**
     * MySQL returns "08:00:00"; the API always uses "08:00".
     */
    public static function time(?string $value): ?string
    {
        return $value !== null ? substr($value, 0, 5) : null;
    }
}
