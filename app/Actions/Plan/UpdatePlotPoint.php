<?php

namespace App\Actions\Plan;

use App\Models\PlotPoint;

/**
 * A plot point's changes, any one field at a time: its thread, its chapter (null for none) and its text.
 */
class UpdatePlotPoint
{
    /**
     * @param  array{thread?: int|string, item?: int|string|null, text?: string}  $data
     */
    public function handle(PlotPoint $point, array $data): PlotPoint
    {
        if (array_key_exists('thread', $data)) {
            $point->plot_thread_id = (int) $data['thread'];
        }

        if (array_key_exists('item', $data)) {
            $point->work_item_id = isset($data['item']) ? (int) $data['item'] : null;
        }

        if (array_key_exists('text', $data)) {
            $point->text = trim($data['text']);
        }

        $point->save();

        return $point;
    }
}
