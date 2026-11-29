<?php

namespace App\Http\Requests;

use App\Support\LibraryPage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The next rows of one Library tab: which tab, and how many rows are already on the page.
 */
class LibraryRowsRequest extends FormRequest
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
            'tab' => ['required', Rule::in(LibraryPage::TABS)],
            'shown' => ['required', 'integer', 'min:0', 'max:100000'],
        ];
    }
}
