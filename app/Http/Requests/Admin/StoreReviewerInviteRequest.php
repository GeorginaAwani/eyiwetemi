<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * An invite to read works: the reviewer's name and email, the works (at least one), and a note if she wants one.
 */
class StoreReviewerInviteRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:254'],
            'works' => ['required', 'array', 'min:1'],
            'works.*' => ['required', 'string', Rule::exists('works', 'slug')],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
