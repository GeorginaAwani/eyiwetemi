<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A new email for the account, which must not be the one it has, nor one that already has an account. Only the address
 * is checked here; the password that confirms the change is checked after it.
 */
class ChangeEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => $this->string('email')->trim()->lower()->toString()]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            'email' => ['bail', 'required', 'email', 'max:255', Rule::notIn([$user->email]), Rule::unique(User::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Type your new email.',
            'email.email' => 'That doesn’t look like an email.',
            'email.not_in' => 'That’s your email now.',
            'email.unique' => 'That email already has an account.',
        ];
    }
}
