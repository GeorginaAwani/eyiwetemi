<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Turns one of the two comment mails on or off: the readers' daily one (r) or the reviewers' at once (v).
 */
class CommentMailRequest extends FormRequest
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
            'key' => ['required', Rule::in(['r', 'v'])],
            'on' => ['required', 'boolean'],
        ];
    }
}
