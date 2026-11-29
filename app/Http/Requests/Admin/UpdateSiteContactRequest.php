<?php

namespace App\Http\Requests\Admin;

use App\Support\SocialNetworks;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Her address, the footer's line and her handles. Each handle is kept without its @ and its spaces.
 */
class UpdateSiteContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The handles are tidied before they are checked.
     */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('links'))) {
            $this->merge(['links' => array_map(
                fn (mixed $link): mixed => is_array($link) ? [...$link, 'handle' => trim(ltrim(trim((string) ($link['handle'] ?? '')), '@'))] : $link,
                $this->input('links'),
            )]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:120'],
            'line' => ['nullable', 'string', 'max:120'],
            'links' => ['nullable', 'array', 'max:12'],
            'links.*.network' => ['required', 'string', Rule::in(SocialNetworks::names())],
            'links.*.handle' => ['nullable', 'string', 'max:120'],
        ];
    }
}
