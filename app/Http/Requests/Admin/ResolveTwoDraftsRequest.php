<?php

namespace App\Http\Requests\Admin;

use App\Models\Work;
use App\Models\WorkItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The choice when two drafts meet: which one to keep, and the page from this device.
 */
class ResolveTwoDraftsRequest extends FormRequest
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
        return [
            'keep' => ['required', Rule::in(['this', 'other'])],
            'body' => ['required', 'array'],
            'body.type' => ['required', Rule::in(['doc'])],
            'revision' => ['required', 'integer', 'min:0'],
        ];
    }
}
