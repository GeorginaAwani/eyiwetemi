<?php

namespace App\Actions\Plan;

use App\Models\PlotThread;
use App\Models\Work;

/**
 * A new plot thread: it takes the next colour in turn, after the work's others.
 */
class CreatePlotThread
{
    /**
     * @param  array{name: string}  $data
     */
    public function handle(Work $work, array $data): PlotThread
    {
        return PlotThread::query()->create([
            'work_id' => $work->id,
            'name' => trim($data['name']),
            'colour' => $work->plotThreads()->count() % 6,
            'position' => (int) $work->plotThreads()->max('position') + 1,
        ]);
    }
}
