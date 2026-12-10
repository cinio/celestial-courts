<?php

namespace App\Http\Requests\FacilityStaffController;

use App\Enums\StaffPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Partial update; `permissions`, when sent, replaces them all.
 */
class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageStaff', $this->route('facility'));
    }

    public function rules(): array
    {
        return [
            'position' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['distinct', Rule::enum(StaffPermission::class)],
        ];
    }
}
