<?php

namespace App\Http\Requests\Admin;

use App\Enums\SitePageKey;
use App\Support\SitePageDraft;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Her draft of a site page, checked against the rules for that page and kept in the shape the page keeps.
 */
class UpdateSitePageDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * A draft that is a list is put into the page's shape before it is checked.
     */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('draft'))) {
            $this->merge(['draft' => SitePageDraft::prepare($this->route('key'), $this->input('draft'))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var SitePageKey $key */
        $key = $this->route('key');

        return SitePageDraft::rules($key);
    }
}
