<?php

namespace App\Http\Requests\Admin;

use App\Http\Controllers\Admin\Plan\PlanEditController;
use App\Models\Work;
use App\Models\WorldEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A world entry's changes, any one field at a time. The entry must be in one of this work's groups.
 */
class UpdateWorldEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Work $work */
        $work = $this->route('work');
        /** @var WorldEntry $entry */
        $entry = $this->route('entry');

        $entry->loadMissing('group:id,work_id');
        abort_unless($entry->group?->work_id === $work->id, 404);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Work $work */
        $work = $this->route('work');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'typedAs' => ['sometimes', 'nullable', 'string', 'max:120'],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:'.PlanEditController::MAX_HTML],
            'group' => ['sometimes', 'required', 'integer', Rule::exists('world_groups', 'id')->where('work_id', $work->id)],
        ];
    }
}
