<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Sending a site page's draft out: whether the change matters (Privacy and Terms can say so), and a line about it.
 */
class PublishSitePageRequest extends FormRequest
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
            'matters' => ['sometimes', 'boolean'],
            'line' => ['sometimes', 'nullable', 'string', 'max:120'],
        ];
    }
}
