<?php

namespace App\Http\Requests\Admin;

use App\Support\ImageStore;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Her picture for a share card: a JPG, PNG or WebP, under 10 MB, for the whole site or for one work.
 */
class UploadSiteSharePictureRequest extends FormRequest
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
            'image' => ['required', ...ImageStore::uploadRules(10240)],
            'slug' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.mimes' => 'That isn’t a picture we can use. Try a JPG, PNG or WebP.',
            'image.max' => 'That picture is too big. Try one under 10 MB.',
        ];
    }
}
