<?php

namespace App\Http\Requests\Facility\FacilityOperatingHour;

use Illuminate\Foundation\Http\FormRequest;

/**
 * PUT /facilities/{facility}/operating-hours/{operatingHour}: one day.
 * Null times close the day.
 */
class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageSchedules', $this->route('facility'));
    }

    public function rules(): array
    {
        return [
            'open_time' => ['nullable', 'required_with:close_time', 'date_format:H:i'],
            'close_time' => ['nullable', 'required_with:open_time', 'date_format:H:i', 'after:open_time'],
        ];
    }
}
