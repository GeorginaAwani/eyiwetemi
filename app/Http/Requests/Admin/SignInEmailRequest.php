<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * The email an admin sign-in step is about. Each step checks it first, before anything else in the step.
 */
class SignInEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Type your email first.',
            'email.email' => 'That doesn’t look like an email.',
        ];
    }

    /**
     * The email as it is looked up: trimmed, in lower case.
     */
    public function normalisedEmail(): string
    {
        return Str::lower(trim($this->string('email')->toString()));
    }
}
