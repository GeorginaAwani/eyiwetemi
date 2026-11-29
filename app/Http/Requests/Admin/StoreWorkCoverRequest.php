<?php

namespace App\Http\Requests\Admin;

use App\Support\ImageStore;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A work's cover: a JPG, PNG or WebP, under 15 MB.
 */
class StoreWorkCoverRequest extends FormRequest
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
            'cover' => ['required', ...ImageStore::uploadRules()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cover.mimes' => 'That isn’t a picture we can use. Try a JPG, PNG or WebP.',
            'cover.max' => 'That picture is too big. Try one under 15 MB.',
        ];
    }
}
