<?php

namespace App\Http\Requests\Admin;

use App\Http\Controllers\Admin\PlanController;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The plan's notes, as html. The cleaning happens in the controller; this only checks the length.
 */
class UpdatePlanNotesRequest extends FormRequest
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
            'html' => ['present', 'nullable', 'string', 'max:'.PlanController::MAX_HTML],
        ];
    }
}
