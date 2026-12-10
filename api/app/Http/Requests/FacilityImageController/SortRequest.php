<?php

namespace App\Http\Requests\FacilityImageController;

use Illuminate\Foundation\Http\FormRequest;

class SortRequest extends FormRequest
{
    /**
     * Ownership is checked here so a non-owner gets 403 before any validation.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('facility'));
    }

    public function rules(): array
    {
        return [
            'sort_order' => 'required|integer|min:1',
        ];
    }
}
