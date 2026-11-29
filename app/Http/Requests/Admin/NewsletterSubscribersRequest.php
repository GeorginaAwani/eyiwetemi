<?php

namespace App\Http\Requests\Admin;

use App\Support\NewsletterItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A page of subscribers, filtered by the kind they asked for and searched by address.
 */
class NewsletterSubscribersRequest extends FormRequest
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
            'kind' => ['nullable', Rule::in(array_keys(NewsletterItem::KIND_LABELS))],
            'page' => ['nullable', 'integer', 'min:1'],
            'q' => ['nullable', 'string', 'max:255'],
        ];
    }
}
