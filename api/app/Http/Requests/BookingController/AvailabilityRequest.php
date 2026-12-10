<?php

namespace App\Http\Requests\BookingController;

use App\Support\LocalTime;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $today = LocalTime::now()->toDateString();
        $lastDay = LocalTime::now()->addDays((int) config('booking.advance_days'))->toDateString();

        return [
            'date' => ['required', 'date_format:Y-m-d', "after_or_equal:{$today}", "before_or_equal:{$lastDay}"],
            'sport_id' => ['nullable', 'integer', Rule::exists('sports', 'id')->withoutTrashed()],
        ];
    }
}
