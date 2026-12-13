<?php

namespace App\Http\Requests\AuthController;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Sign in with `login` (an email or a username) and a password. `email` is
 * still accepted for clients that send it; one of the two is required.
 */
class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'login' => ['required_without:email', 'string', 'max:255'],
            'email' => ['required_without:login', 'email'],

            'password' => [
                'required',
                'string',
            ],
        ];
    }

    /**
     * The email or username the person typed, trimmed and lowercased
     * (usernames are stored lowercase).
     */
    public function identifier(): string
    {
        return mb_strtolower(trim((string) ($this->validated('login') ?? $this->validated('email'))));
    }
}
