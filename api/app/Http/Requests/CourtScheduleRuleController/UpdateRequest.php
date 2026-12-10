<?php

namespace App\Http\Requests\CourtScheduleRuleController;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PUT /courts/{court}/schedule-rules/{scheduleRule}
 */
class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageSchedules', $this->route('court'));
    }

    public function rules(): array
    {
        return [
            'day_of_week' => [
                'required',
                'integer',
                'between:1,7',
                Rule::unique('court_schedule_rules', 'day_of_week')
                    ->where('court_id', $this->route('court')->id)
                    ->withoutTrashed()
                    ->ignore($this->route('schedule_rule')),
            ],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'effective_from' => ['nullable', 'date_format:Y-m-d'],
            'effective_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:effective_from'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
