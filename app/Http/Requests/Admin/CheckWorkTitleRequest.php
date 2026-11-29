<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A title she is typing into the New work dialog, and the work it is being checked against (by slug), if any.
 */
class CheckWorkTitleRequest extends FormRequest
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
            'title' => ['nullable', 'string', 'max:300'],
            'except' => ['nullable', 'string'],
        ];
    }
}
