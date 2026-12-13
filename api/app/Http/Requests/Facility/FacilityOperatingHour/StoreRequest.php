<?php

namespace App\Http\Requests\Facility\FacilityOperatingHour;

use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    /**
     * Ownership is checked here so a non-owner gets 403 before any validation.
     */
    public function authorize(): bool
    {
        // Opening hours are the owner's call, not staff's.
        return $this->user()->can('manageHours', $this->route('facility'));
    }

    public function rules(): array
    {
        return [
            '*.day_of_week' => [
                'required',
                'integer',
                'between:1,7',
                'distinct',
            ],

            '*.open_time' => [
                'nullable',
                'required_with:*.close_time',
                'date_format:H:i',
            ],

            '*.close_time' => [
                'nullable',
                'required_with:*.open_time',
                'date_format:H:i',
                'after:*.open_time',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator) {
                $days = collect($this->input())
                    ->pluck('day_of_week')
                    ->filter()
                    ->unique()
                    ->sort()
                    ->values()
                    ->toArray();

                if ($days !== range(1, 7)) {
                    $validator->errors()->add(
                        'day_of_week',
                        'All seven days of the week (1-7) must be provided.',
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            '*.day_of_week.required' => 'The day of week is required.',
            '*.day_of_week.between' => 'The day of week must be between 1 and 7.',
            '*.day_of_week.distinct' => 'Each day of the week must be unique.',
            '*.open_time.required' => 'The opening time is required.',
            '*.open_time.date_format' => 'The opening time must use HH:MM format.',
            '*.close_time.required' => 'The closing time is required.',
            '*.close_time.date_format' => 'The closing time must use HH:MM format.',
            '*.close_time.after' => 'The closing time must be after the opening time.',
        ];
    }
}
