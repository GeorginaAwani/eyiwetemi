<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The upcoming send: its words, its time (a day and a time, or null for the weekly slot) and whether it is held.
 */
class NewsletterNextRequest extends FormRequest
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
            'lines' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'at' => ['sometimes', 'nullable', 'array'],
            'at.day' => ['required_with:at', 'date_format:Y-m-d'],
            'at.time' => ['required_with:at', 'date_format:H:i'],
            'held' => ['sometimes', 'boolean'],
        ];
    }
}
