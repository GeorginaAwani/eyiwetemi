<?php

namespace App\Http\Requests\Admin;

use App\Http\Controllers\Admin\Plan\PlanEditController;
use App\Models\Character;
use App\Models\Work;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A character's changes, any one field at a time. The character must be one of this work's.
 */
class UpdateCharacterRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Work $work */
        $work = $this->route('work');
        /** @var Character $character */
        $character = $this->route('character');

        abort_unless($character->work_id === $work->id, 404);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'typedAs' => ['sometimes', 'nullable', 'string', 'max:120'],
            'aliases' => ['sometimes', 'nullable', 'array', 'max:10'],
            'aliases.*' => ['nullable', 'string', 'max:120'],
            'role' => ['sometimes', 'nullable', 'string', 'max:160'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:'.PlanEditController::MAX_HTML],
        ];
    }
}
