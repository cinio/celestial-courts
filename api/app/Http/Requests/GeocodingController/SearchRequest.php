<?php

namespace App\Http\Requests\GeocodingController;

use Illuminate\Foundation\Http\FormRequest;

class SearchRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'q' => ['required', 'string', 'min:3', 'max:200'],
        ];
    }
}
