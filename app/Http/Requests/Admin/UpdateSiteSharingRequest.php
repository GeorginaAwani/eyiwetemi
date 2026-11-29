<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A share card's line and whether her own picture is used, for the whole site (no slug) or for one work.
 */
class UpdateSiteSharingRequest extends FormRequest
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
            'slug' => ['present', 'nullable', 'string', 'max:255'],
            'own' => ['sometimes', 'boolean'],
            'line' => ['sometimes', 'nullable', 'string', 'max:160'],
        ];
    }
}
