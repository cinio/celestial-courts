<?php

namespace App\Http\Requests\CourtImageController;

use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    /**
     * Permission is checked here so a non-manager gets 403 before any validation.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('court'));
    }

    public function rules(): array
    {
        return [
            // No SVG: it can carry scripts and is served from the public disk.
            'image' => 'required|image|mimes:jpeg,jpg,png,webp|max:5120',
        ];
    }
}
