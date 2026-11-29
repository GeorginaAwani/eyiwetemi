<?php

namespace App\Http\Requests\Admin;

use App\Enums\PublishStatus;
use App\Enums\WorkItemType;
use App\Models\Work;
use App\Models\WorkItem;
use Illuminate\Foundation\Http\FormRequest;

/**
 * When a chapter or piece goes out. A part can't be scheduled, nor an item already out.
 */
class ScheduleWorkItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Work $work */
        $work = $this->route('work');
        /** @var WorkItem $item */
        $item = $this->route('item');

        abort_unless($item->work_id === $work->id, 404);
        abort_if($item->type === WorkItemType::Part || $item->status === PublishStatus::Published, 422);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'day' => ['required', 'date_format:Y-m-d'],
            'time' => ['required', 'date_format:H:i'],
        ];
    }
}
