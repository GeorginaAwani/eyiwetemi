<?php

namespace App\Http\Requests\Admin;

use App\Models\Work;
use App\Models\WorkItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A page of the writing screen, saved as the draft. The page itself is cleaned by the controller; this checks the rest.
 */
class SaveDraftRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Work $work */
        $work = $this->route('work');
        /** @var WorkItem $item */
        $item = $this->route('item');

        abort_unless($item->work_id === $work->id, 404);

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
            'body' => ['sometimes', 'array'],
            'body.type' => ['required_with:body', Rule::in(['doc'])],
            'base' => ['sometimes', 'integer', 'min:0'],
            'title' => ['sometimes', 'nullable', 'string', 'max:300'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'pov' => ['sometimes', 'nullable', 'integer', Rule::exists('characters', 'id')->where('work_id', $work->id)],
            'quote' => ['sometimes', 'nullable', 'array'],
            'quote.q' => ['nullable', 'string', 'max:2000'],
            'quote.by' => ['nullable', 'string', 'max:300'],
            'soundtrack' => ['sometimes', 'nullable', 'string', 'max:500', 'regex:#^https://(www\.|m\.|music\.)?(youtube\.com|youtu\.be|open\.spotify\.com)/#i'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'soundtrack.regex' => 'Paste a YouTube or Spotify link.',
        ];
    }
}
