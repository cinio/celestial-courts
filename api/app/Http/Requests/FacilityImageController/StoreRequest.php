<?php

namespace App\Http\Requests\FacilityImageController;

use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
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
            // No SVG: it can carry scripts and is served from the public disk.
            'image' => 'required|image|mimes:jpeg,jpg,png,webp|max:5120',
            'alt_text' => 'nullable|string|max:255',
        ];
    }
}
