<?php

namespace App\Http\Requests\Admin;

use App\Support\ImageStore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A research item: a link (its address is needed), a note, a picture or a PDF. The picture or PDF is required only for
 * its own kind, and the file rules follow the kind sent.
 */
class StoreResearchItemRequest extends FormRequest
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
        $kind = (string) $this->input('kind');
        $isUpload = in_array($kind, ['img', 'file'], true);

        return [
            'kind' => ['required', Rule::in(['link', 'note', 'img', 'file'])],
            'url' => [$kind === 'link' ? 'required' : 'nullable', 'url:http,https', 'max:2048'],
            'title' => ['nullable', 'string', 'max:300'],
            'note' => ['nullable', 'string', 'max:5000'],
            'file' => [$isUpload ? 'required' : 'nullable', ...($kind === 'img' ? ImageStore::uploadRules() : ['file', 'mimes:pdf', 'max:25600'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.mimes' => 'That isn’t a file we can keep. Pictures go in as JPG, PNG or WebP; papers as PDF.',
            'file.max' => 'That file is too big. Pictures can be up to 15 MB, PDFs up to 25 MB.',
        ];
    }
}
