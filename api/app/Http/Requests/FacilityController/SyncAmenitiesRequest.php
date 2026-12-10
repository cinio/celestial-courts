<?php

namespace App\Http\Requests\FacilityController;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PUT /facilities/{facility}/amenities: the facility's full amenity list.
 */
class SyncAmenitiesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('facility'));
    }

    public function rules(): array
    {
        return [
            'amenity_ids' => ['present', 'array'],
            'amenity_ids.*' => ['integer', 'distinct', Rule::exists('amenities', 'id')->withoutTrashed()->where('is_active', true)],
        ];
    }
}
