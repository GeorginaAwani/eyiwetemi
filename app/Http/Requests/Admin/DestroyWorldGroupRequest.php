<?php

namespace App\Http\Requests\Admin;

use App\Models\Work;
use App\Models\WorldGroup;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Where a deleted group's entries go: another group in this work, or the first one left.
 */
class DestroyWorldGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Work $work */
        $work = $this->route('work');
        /** @var WorldGroup $group */
        $group = $this->route('group');

        abort_unless($group->work_id === $work->id, 404);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'move_to' => ['nullable', 'integer'],
        ];
    }
}
