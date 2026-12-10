<?php

namespace App\Http\Requests\CourtController;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PUT /courts/{court}: a court cannot move to another facility.
 */
class UpdateRequest extends FormRequest
{
    /**
     * Ownership is checked here so a non-owner gets 403 before any validation.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('court'));
    }

    public function rules(): array
    {
        $court = $this->route('court');

        return [
            'sport_id' => ['required', 'integer', Rule::exists('sports', 'id')->withoutTrashed()],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('courts', 'name')
                    ->where('facility_id', $court->facility_id)
                    ->where('sport_id', $this->input('sport_id'))
                    ->ignore($court->id),
            ],
            'court_number' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
