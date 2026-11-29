<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The weekly slot she sends at: a day of the week, and a time on the half hour.
 */
class NewsletterWeeklyRequest extends FormRequest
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
            'day' => ['required', 'integer', 'between:0,6'],
            'time' => ['required', 'string', 'regex:/^([01]\d|2[0-3]):(00|30)$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'time.regex' => 'Pick a time on the half hour.',
        ];
    }
}
