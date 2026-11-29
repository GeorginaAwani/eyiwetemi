<?php

namespace App\Http\Requests\Admin;

use App\Models\Work;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A new world entry: its name, in a group of this work.
 */
class StoreWorldEntryRequest extends FormRequest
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
        /** @var Work $work */
        $work = $this->route('work');

        return [
            'group' => ['required', 'integer', Rule::exists('world_groups', 'id')->where('work_id', $work->id)],
            'name' => ['required', 'string', 'max:120'],
        ];
    }
}
