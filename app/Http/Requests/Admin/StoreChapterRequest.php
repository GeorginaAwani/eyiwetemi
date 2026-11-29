<?php

namespace App\Http\Requests\Admin;

use App\Enums\WorkKind;
use App\Models\Work;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A new chapter or part: only a novel or a collection takes one (a part is for a novel alone, checked when it is made).
 */
class StoreChapterRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Work $work */
        $work = $this->route('work');

        abort_unless(in_array($work->kind, [WorkKind::Novel, WorkKind::Collection], true), 404);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['chapter', 'part'])],
            'after' => ['nullable', 'integer'],
        ];
    }
}
