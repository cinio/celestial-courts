<?php

namespace App\Http\Requests\CourtPricingRuleController;

/**
 * Partial update: send only what changes (e.g. just is_active to turn a
 * price off, or just price). Times come as a pair; null clears them.
 */
class UpdateRequest extends StoreRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['name'] = ['sometimes', 'string', 'max:255'];
        $rules['price'] = ['sometimes', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'];

        return $rules;
    }
}
