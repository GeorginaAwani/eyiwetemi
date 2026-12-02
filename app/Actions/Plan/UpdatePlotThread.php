<?php

namespace App\Actions\Plan;

use App\Models\PlotThread;

/**
 * A thread's name or colour, any one at a time.
 */
class UpdatePlotThread
{
    /**
     * @param  array{name?: string, colour?: int|string}  $data
     */
    public function handle(PlotThread $thread, array $data): PlotThread
    {
        if (array_key_exists('name', $data)) {
            $thread->name = trim($data['name']);
        }

        if (array_key_exists('colour', $data)) {
            $thread->colour = (int) $data['colour'];
        }

        $thread->save();

        return $thread;
    }
}
