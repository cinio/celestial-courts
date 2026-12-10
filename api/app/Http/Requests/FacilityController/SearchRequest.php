<?php

namespace App\Http\Requests\FacilityController;

use App\Support\LocalTime;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $today = LocalTime::now()->toDateString();
        $lastBookable = LocalTime::now()->addDays((int) config('booking.advance_days'))->toDateString();

        return [
            'mine' => ['sometimes', 'boolean'],
            'q' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'sport_id' => ['nullable', 'integer', Rule::exists('sports', 'id')->withoutTrashed()],
            'lat' => ['nullable', 'required_with:lng', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'required_with:lat', 'numeric', 'between:-180,180'],
            'radius_km' => ['nullable', 'numeric', 'min:0.5', 'max:100'],
            'date' => ['nullable', 'required_with:start_time', 'date_format:Y-m-d', "after_or_equal:{$today}", "before_or_equal:{$lastBookable}"],
            // A time range ("17:00" to "20:00") needs a date; withValidator caps its length.
            'start_time' => ['nullable', 'required_with:end_time', 'date_format:H:i'],
            'end_time' => ['nullable', 'required_with:start_time', 'date_format:H:i', 'after:start_time'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $start = $this->input('start_time');
            $end = $this->input('end_time');

            if ($validator->errors()->isNotEmpty() || !is_string($start) || !is_string($end)) {
                return;
            }

            $minutes = (strtotime("1970-01-01 {$end}") - strtotime("1970-01-01 {$start}")) / 60;
            $max = (int) config('booking.max_slots') * (int) config('booking.slot_minutes');

            if ($minutes > $max) {
                $validator->errors()->add('end_time', 'Search at most ' . ($max / 60) . ' hours at a time.');
            }
        });
    }
}
