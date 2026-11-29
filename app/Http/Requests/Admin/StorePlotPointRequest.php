<?php

namespace App\Http\Requests\Admin;

use App\Models\Work;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A new plot point: its text, on a thread of this work, and optionally against one of its chapters or pieces.
 */
class StorePlotPointRequest extends FormRequest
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
            'thread' => ['required', 'integer', Rule::exists('plot_threads', 'id')->where('work_id', $work->id)],
            'item' => ['nullable', 'integer', Rule::exists('work_items', 'id')->where('work_id', $work->id)],
            'text' => ['required', 'string', 'max:500'],
        ];
    }
}
