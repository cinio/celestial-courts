<?php

namespace App\Http\Requests\CancellationPolicyController;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A rule says: cancel at least `hours_before_booking` hours before the start
 * and get `refund_percentage` back.
 */
class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('managePricing', $this->route('facility'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_default' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            ...self::ruleRules('required'),
        ];
    }

    public static function ruleRules(string $presence): array
    {
        return [
            'rules' => [$presence, 'array', 'min:1', 'max:10'],
            'rules.*.hours_before_booking' => ['required', 'integer', 'min:0', 'max:8760', 'distinct'],
            'rules.*.refund_percentage' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
        ];
    }
}
