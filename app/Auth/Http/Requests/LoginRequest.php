<?php

namespace App\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class LoginRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            // PostgreSQL rejects a query with a null byte, which the rule `email` accepts.
            'email'    => ['required', 'string', 'email', 'not_regex:/[[:cntrl:]]/', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.*'    => 'Escribe un correo válido.',
            'password.*' => 'Escribe tu contraseña.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email) && mb_check_encoding($email, 'UTF-8')) {
            $this->merge(['email' => Str::lower($email)]);
        }
    }

    protected function getRedirectUrl(): string
    {
        return route('tenants.login', ['tenant' => tenant('id')]);
    }
}
