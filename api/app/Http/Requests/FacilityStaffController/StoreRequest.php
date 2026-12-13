<?php

namespace App\Http\Requests\FacilityStaffController;

use App\Enums\StaffPermission;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Add a staff member in one of two ways:
 *  - create a new account: name, username and password (no email needed;
 *    the person signs in with the username), or
 *  - link an existing account by its email.
 */
class StoreRequest extends FormRequest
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
            'email' => ['required_without:username', 'prohibits:username', 'email'],

            'username' => ['required_without:email', ...User::usernameRules()],
            'name' => ['required_with:username', 'string', 'max:255'],
            'password' => ['required_with:username', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:20'],

            'position' => ['nullable', 'string', 'max:255'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['distinct', Rule::enum(StaffPermission::class)],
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
