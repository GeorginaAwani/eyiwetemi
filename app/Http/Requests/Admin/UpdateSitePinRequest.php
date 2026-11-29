<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Pins a work with something out, until a day and time (West Africa Time). The work and the time in the future are
 * checked by the controller.
 */
class UpdateSitePinRequest extends FormRequest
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
            'slug' => ['required', 'string', 'max:255'],
            'until' => ['required', 'array'],
            'until.day' => ['required', 'date_format:Y-m-d'],
            'until.time' => ['required', 'date_format:H:i'],
        ];
    }
}
