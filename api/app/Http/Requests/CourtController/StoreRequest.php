<?php

namespace App\Http\Requests\CourtController;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /facilities/{facility}/courts: the facility comes from the route.
 */
class StoreRequest extends FormRequest
{
    /**
     * Ownership is checked here so a non-owner gets 403 before any validation.
     */
    public function authorize(): bool
    {
        return $this->user()->can('manageCourts', $this->route('facility'));
    }

    public function rules(): array
    {
        return [
            'sport_id' => ['required', 'integer', Rule::exists('sports', 'id')->withoutTrashed()],
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('courts', 'name')
                    ->where('facility_id', $this->route('facility')->id)
                    ->where('sport_id', $this->input('sport_id')),
            ],
            'court_number' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
