<?php

namespace App\Http\Requests;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Deleting an account needs the reader's username typed to confirm it.
 */
class DeleteAccountRequest extends FormRequest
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
            'username' => ['required', function (string $attribute, mixed $value, Closure $fail): void {
                /** @var User $user */
                $user = $this->user();

                if ($this->string('username')->trim()->lower()->toString() !== Str::lower($user->username)) {
                    $fail('Type your username to confirm.');
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required' => 'Type your username to confirm.',
        ];
    }
}
