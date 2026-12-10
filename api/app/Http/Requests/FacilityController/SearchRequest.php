<?php

namespace App\Http\Requests\FacilityController;

use App\Support\LocalTime;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'date' => ['nullable', 'date_format:Y-m-d', "after_or_equal:{$today}", "before_or_equal:{$lastBookable}"],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}
