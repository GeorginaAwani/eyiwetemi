<?php

namespace App\Actions\Plan;

use App\Models\PlotPoint;
use App\Models\Work;

/**
 * A new plot point, at the end of the work's points, on one of its threads and optionally against one of its chapters.
 */
class CreatePlotPoint
{
    /**
     * @param  array{thread: int|string, item?: int|string|null, text: string}  $data
     */
    public function handle(Work $work, array $data): PlotPoint
    {
        return PlotPoint::query()->create([
            'plot_thread_id' => (int) $data['thread'],
            'work_item_id' => isset($data['item']) ? (int) $data['item'] : null,
            'text' => trim($data['text']),
            'position' => (int) PlotPoint::query()->whereIn('plot_thread_id', $work->plotThreads()->select('id'))->max('position') + 1,
        ]);
    }
}
