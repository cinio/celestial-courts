<?php

namespace App\Http\Requests\FacilityBlockController;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Block one or more courts from start_time to end_time on date, and the
 * same weekday for repeat_weeks weeks in total (1 = just that day).
 */
class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageSchedules', $this->route('facility'));
    }

    public function rules(): array
    {
        return [
            'court_ids' => ['required', 'array', 'min:1'],
            'court_ids.*' => ['integer', 'distinct'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'repeat_weeks' => ['nullable', 'integer', 'min:1', 'max:52'],
            'reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'skip_conflicts' => ['nullable', 'boolean'],
        ];
    }
}
