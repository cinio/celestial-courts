<?php

namespace App\Http\Requests\CourtScheduleRuleController;

use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'court_id' => ['required', 'integer', 'exists:courts,id',],
            'schedules' => ['required', 'array', 'min:1',],
            'schedules.*.day_of_week' => ['required', 'integer', 'between:1,7', 'distinct',],
            'schedules.*.start_time' => ['required', 'date_format:H:i:s',],
            'schedules.*.end_time' => ['required', 'date_format:H:i:s', 'after:schedules.*.start_time',],
            'schedules.*.effective_from' => ['nullable', 'date_format:Y-m-d',],
            'schedules.*.effective_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:schedules.*.effective_from',],
            'schedules.*.is_active' => ['sometimes', 'boolean',],
        ];
    }
}
