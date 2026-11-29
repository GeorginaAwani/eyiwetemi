<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A new day for a pin's end. Its time of day is kept.
 */
class MoveSitePinDateRequest extends FormRequest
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
            'until' => ['required', 'string', 'date_format:Y-m-d'],
        ];
    }
}
