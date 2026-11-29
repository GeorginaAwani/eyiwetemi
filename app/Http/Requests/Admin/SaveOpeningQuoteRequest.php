<?php

namespace App\Http\Requests\Admin;

use App\Enums\WorkKind;
use App\Models\Work;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The opening quote of a novel, and who it is by. Either may be left blank.
 */
class SaveOpeningQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Work $work */
        $work = $this->route('work');

        abort_unless($work->kind === WorkKind::Novel, 404);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:2000'],
            'by' => ['nullable', 'string', 'max:300'],
        ];
    }
}
