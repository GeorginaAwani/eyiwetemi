<?php

namespace App\Http\Requests\Admin;

use App\Models\Work;
use App\Support\NewsletterPlan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The welcome letter: her words, and up to three public works to start with.
 */
class NewsletterWelcomeRequest extends FormRequest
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
            'lines' => ['sometimes', 'nullable', 'string', 'max:3000'],
            'works' => ['sometimes', 'array', 'max:'.NewsletterPlan::WELCOME_WORKS],
            'works.*' => ['string', 'distinct', Rule::in(Work::query()->listed()->pluck('slug')->all())],
        ];
    }
}
