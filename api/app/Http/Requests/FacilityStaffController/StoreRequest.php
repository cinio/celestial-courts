<?php

namespace App\Http\Requests\FacilityStaffController;

use App\Enums\StaffPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageStaff', $this->route('facility'));
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'position' => ['nullable', 'string', 'max:255'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['distinct', Rule::enum(StaffPermission::class)],
        ];
    }
}
