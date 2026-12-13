<?php

namespace App\Http\Requests\FacilityStaffController;

use Illuminate\Foundation\Http\FormRequest;

/**
 * An owner sets a new password for a staff account they created.
 */
class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageStaff', $this->route('facility'));
    }

    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }
}
