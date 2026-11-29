<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A username as it is typed, and the name beside it (the live check in the sign-up form).
 */
class CheckUsernameRequest extends FormRequest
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
            'u' => ['required', 'string', 'max:40'],
            'name' => ['nullable', 'string', 'max:80'],
        ];
    }
}
