<?php

namespace App\Http\Requests\Admin;

use App\Models\ResearchItem;
use App\Models\Work;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A research item's changes, any one field at a time. The item must be one of this work's. Ties are checked by the
 * controller, against what this work owns.
 */
class UpdateResearchItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Work $work */
        $work = $this->route('work');
        /** @var ResearchItem $research */
        $research = $this->route('research');

        abort_unless($research->work_id === $work->id, 404);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'nullable', 'string', 'max:300'],
            'url' => ['sometimes', 'required', 'url:http,https', 'max:2048'],
            'note' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'ties' => ['sometimes', 'array', 'max:200'],
            'ties.*' => ['string', Rule::regex('/^(c|e|t|i):\d+$/')],
        ];
    }
}
