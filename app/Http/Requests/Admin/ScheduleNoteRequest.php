<?php

namespace App\Http\Requests\Admin;

use App\Enums\PublishStatus;
use App\Models\Note;
use Illuminate\Foundation\Http\FormRequest;

/**
 * When a note goes out. A note that is already out can't be scheduled.
 */
class ScheduleNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Note $note */
        $note = $this->route('note');

        abort_if($note->status === PublishStatus::Published, 422);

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
