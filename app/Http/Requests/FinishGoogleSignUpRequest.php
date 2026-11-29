<?php

namespace App\Http\Requests;

use App\Rules\Username;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * The username a new reader picks after signing in with Google. Only possible while a Google sign-up is waiting.
 */
class FinishGoogleSignUpRequest extends FormRequest
{
    public function authorize(): bool
    {
        abort_unless(is_array($this->session()->get('google.pending')), 419);

        return true;
    }

    /**
     * The username is tidied before it is checked.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['username' => Str::lower(trim($this->string('username')->toString()))]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'username' => [new Username],
        ];
    }
}
