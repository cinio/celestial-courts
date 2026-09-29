<?php

namespace App\Http\Requests\CourtController;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $courtId = $this->route('court');
        return [
            'facility_id' => 'required|exists:facilities,id',

            'sport_id' => 'required|exists:sports,id',

            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('courts', 'name')
                    ->where('facility_id', $this->facility_id)
                    ->where('sport_id', $this->sport_id)
                    ->ignore($courtId),
            ],

            'court_number' => 'required|integer',

            'description' => 'nullable|string',
        ];
    }
}
