<?php

namespace App\Http\Requests\FacilityStaffController;

use App\Enums\StaffPermission;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Partial update; `permissions`, when sent, replaces them all.
 * `name`, `username` and `phone` change the person's account, so they are
 * only accepted for accounts the facility owner created (see the service).
 */
class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageStaff', $this->route('facility'));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('username'))) {
            $this->merge(['username' => mb_strtolower(trim($this->input('username')))]);
        }
    }

    public function rules(): array
    {
        return [
            'position' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['distinct', Rule::enum(StaffPermission::class)],

            'name' => ['sometimes', 'string', 'max:255'],
            'username' => ['sometimes', ...User::usernameRules($this->route('staff')?->user_id)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.regex' => 'Use only lowercase letters, numbers, dots, dashes and underscores.',
            'username.unique' => 'This username is already taken.',
        ];
    }
}
