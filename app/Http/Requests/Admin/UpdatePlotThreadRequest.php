<?php

namespace App\Http\Requests\Admin;

use App\Models\PlotThread;
use App\Models\Work;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A thread's name or colour, any one at a time. The thread must be one of this work's.
 */
class UpdatePlotThreadRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Work $work */
        $work = $this->route('work');
        /** @var PlotThread $thread */
        $thread = $this->route('thread');

        abort_unless($thread->work_id === $work->id, 404);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:60'],
            'colour' => ['sometimes', 'integer', 'between:0,5'],
        ];
    }
}
