<?php

namespace App\Http\Requests\Admin;

use App\Models\Work;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A link between two of the work's characters, with an optional label. The two must be different.
 */
class StoreCharacterLinkRequest extends FormRequest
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
            'character' => ['required', 'integer', Rule::exists('characters', 'id')->where('work_id', $work->id)],
            'to' => ['required', 'integer', 'different:character', Rule::exists('characters', 'id')->where('work_id', $work->id)],
            'label' => ['nullable', 'string', 'max:80'],
        ];
    }
}
