<?php

namespace App\Http\Requests\CourtBlockController;

use App\Support\LocalTime;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Used for create and update. Times are facility-local "Y-m-d H:i".
 */
class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageSchedules', $this->route('court'));
    }

    public function rules(): array
    {
        return [
            'start_at' => ['required', 'date_format:' . LocalTime::FORMAT],
            'end_at' => [
                'required',
                'date_format:' . LocalTime::FORMAT,
                'after:start_at',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (is_string($value) && $value <= LocalTime::nowString()) {
                        $fail('The block must end in the future.');
                    }
                },
            ],
            'reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
