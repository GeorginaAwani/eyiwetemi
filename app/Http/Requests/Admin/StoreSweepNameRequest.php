<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A name for a sweep: the plain name, and its readings with "|" between two.
 */
class StoreSweepNameRequest extends FormRequest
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
            'plain' => ['required', 'string', 'max:120'],
            'readings' => ['nullable', 'string', 'max:400'],
        ];
    }
}
