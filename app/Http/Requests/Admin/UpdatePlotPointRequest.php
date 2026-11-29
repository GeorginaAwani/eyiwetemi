<?php

namespace App\Http\Requests\Admin;

use App\Models\PlotPoint;
use App\Models\Work;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A plot point's changes, any one field at a time. The point must sit on one of this work's threads.
 */
class UpdatePlotPointRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Work $work */
        $work = $this->route('work');
        /** @var PlotPoint $point */
        $point = $this->route('point');

        $point->loadMissing('thread:id,work_id');
        abort_unless($point->thread?->work_id === $work->id, 404);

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
            'thread' => ['sometimes', 'required', 'integer', Rule::exists('plot_threads', 'id')->where('work_id', $work->id)],
            'item' => ['sometimes', 'nullable', 'integer', Rule::exists('work_items', 'id')->where('work_id', $work->id)],
            'text' => ['sometimes', 'required', 'string', 'max:500'],
        ];
    }
}
