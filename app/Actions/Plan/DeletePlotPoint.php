<?php

namespace App\Actions\Plan;

use App\Models\PlotPoint;

/**
 * A plot point is removed from its thread.
 */
class DeletePlotPoint
{
    public function handle(PlotPoint $point): void
    {
        $point->delete();
    }
}
