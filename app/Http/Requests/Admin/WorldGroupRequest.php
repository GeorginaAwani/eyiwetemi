<?php

namespace App\Http\Requests\Admin;

use App\Models\Work;
use App\Models\WorldGroup;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A world group's name, when it is made or renamed. A group being renamed must be one of this work's.
 */
class WorldGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $group = $this->route('group');

        if ($group instanceof WorldGroup) {
            /** @var Work $work */
            $work = $this->route('work');

            abort_unless($group->work_id === $work->id, 404);
        }

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
        ];
    }
}
