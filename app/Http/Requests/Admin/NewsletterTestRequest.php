<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The email to send to the author's own address as a test: the upcoming send or the welcome letter.
 */
class NewsletterTestRequest extends FormRequest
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
        ];
    }
}
