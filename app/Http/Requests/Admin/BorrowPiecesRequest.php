<?php

namespace App\Http\Requests\Admin;

use App\Enums\WorkKind;
use App\Models\Work;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The pieces a collection takes in: at least one, each a piece of the collection's kind (a story when it has none).
 */
class BorrowPiecesRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Work $work */
        $work = $this->route('work');

        abort_unless($work->kind === WorkKind::Collection, 404);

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
            'works' => ['required', 'array', 'min:1'],
            'works.*' => ['integer', Rule::exists('works', 'id')->where('kind', $work->collection_kind?->value ?? 'story')],
        ];
    }
}
