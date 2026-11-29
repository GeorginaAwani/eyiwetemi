<?php

namespace App\Http\Requests\Admin;

use App\Models\Work;
use App\Models\WorkItem;
use App\Support\ImageStore;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A picture in an essay or story: a JPG, PNG or WebP, under 15 MB.
 */
class StoreWriteImageRequest extends FormRequest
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
            'image' => ['required', ...ImageStore::uploadRules()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.mimes' => 'That isn’t a picture we can use. Try a JPG, PNG or WebP.',
            'image.max' => 'That picture is too big. Try one under 15 MB.',
        ];
    }
}
