<?php

namespace App\Http\Requests\Admin;

use App\Models\CharacterLink;
use App\Models\Work;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A link's label. The link must join two of this work's characters.
 */
class UpdateCharacterLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Work $work */
        $work = $this->route('work');
        /** @var CharacterLink $link */
        $link = $this->route('link');

        $link->loadMissing('character:id,work_id');
        abort_unless($link->character?->work_id === $work->id, 404);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'label' => ['present', 'nullable', 'string', 'max:80'],
        ];
    }
}
