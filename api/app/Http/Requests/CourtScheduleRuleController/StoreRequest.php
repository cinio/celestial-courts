<?php

namespace App\Http\Requests\CourtScheduleRuleController;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /courts/{court}/schedule-rules: one rule per day of the week.
 */
class StoreRequest extends FormRequest
{
    /**
     * Ownership is checked here so a non-owner gets 403 before any validation.
     */
    public function authorize(): bool
    {
        return $this->user()->can('manageSchedules', $this->route('court'));
    }

    public function rules(): array
    {
        return [
            'schedules' => ['required', 'array', 'min:1', 'max:7'],
            'schedules.*.day_of_week' => ['required', 'integer', 'between:1,7', 'distinct'],
            'schedules.*.start_time' => ['required', 'date_format:H:i'],
            'schedules.*.end_time' => ['required', 'date_format:H:i', 'after:schedules.*.start_time'],
            'schedules.*.effective_from' => ['nullable', 'date_format:Y-m-d'],
            'schedules.*.effective_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:schedules.*.effective_from'],
            'schedules.*.is_active' => ['sometimes', 'boolean'],
        ];
    }
}
