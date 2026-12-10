<?php

namespace App\Http\Requests\CancellationPolicyController;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Partial update; `rules`, when sent, replaces all rules.
 */
class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('managePricing', $this->route('facility'));
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'is_default' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            ...StoreRequest::ruleRules('sometimes'),
        ];
    }
}
