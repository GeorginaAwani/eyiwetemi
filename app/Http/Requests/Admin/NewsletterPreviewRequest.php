<?php

namespace App\Http\Requests\Admin;

use App\Support\NewsletterItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The email to preview: the upcoming send (for one kind of reader, when asked) or the welcome letter.
 */
class NewsletterPreviewRequest extends FormRequest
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
            'what' => ['required', Rule::in(['send', 'welcome'])],
            'kind' => ['nullable', Rule::in(array_keys(NewsletterItem::KIND_LABELS))],
        ];
    }
}
