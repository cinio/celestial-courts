<?php

namespace App\Http\Requests\CourtPricingRuleController;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Used for create and update. Leave day_of_week out for "every day" and the
 * times out for "all day".
 */
class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('managePricing', $this->route('court'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'day_of_week' => ['nullable', 'integer', 'between:1,7'],
            'start_time' => ['nullable', 'required_with:end_time', 'date_format:H:i'],
            'end_time' => ['nullable', 'required_with:start_time', 'date_format:H:i', 'after:start_time'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'effective_from' => ['nullable', 'date_format:Y-m-d'],
            'effective_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:effective_from'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
