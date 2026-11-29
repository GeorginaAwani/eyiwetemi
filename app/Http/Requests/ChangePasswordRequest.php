<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A new password. A reader who has one must type their current password too; one who signed in with Google only adds one.
 */
class ChangePasswordRequest extends FormRequest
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
        $rules = [
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ];

        if ($this->hasPassword()) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $messages = [
            'password.required' => 'Type a new password.',
            'password.min' => 'At least 8 characters.',
        ];

        if ($this->hasPassword()) {
            $messages['current_password.required'] = 'Type your current password.';
            $messages['current_password.current_password'] = 'That password doesn’t match.';
        }

        return $messages;
    }

    private function hasPassword(): bool
    {
        /** @var User $user */
        $user = $this->user();

        return $user->password !== null;
    }
}
