<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * How a chapter reads. Only the settings sent are checked; the rest stay as they are.
 */
class ChangeReadingRequest extends FormRequest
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
            'size' => ['sometimes', 'integer', 'between:1,4'],
            'font' => ['sometimes', 'in:serif,sans'],
            'width' => ['sometimes', 'in:narrow,wide'],
            'lines' => ['sometimes', 'in:close,airy'],
            'theme' => ['sometimes', 'in:white,paper,grey,night'],
        ];
    }
}
