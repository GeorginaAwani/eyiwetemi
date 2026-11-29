<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The autosave of a note's draft: its words, the work it is about, its picture and whether followers hear of it.
 */
class UpdateNoteDraftRequest extends FormRequest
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
            'body' => ['sometimes', 'array'],
            'body.type' => ['required_with:body', Rule::in(['doc'])],
            'work' => ['sometimes', 'nullable', 'string', Rule::exists('works', 'slug')],
            'photo' => ['sometimes', 'nullable', 'integer', Rule::exists('media', 'id')],
            'quiet' => ['sometimes', 'boolean'],
        ];
    }
}
