<?php

namespace App\Http\Controllers\Admin\Plan;

use App\Http\Requests\Admin\StorePlotPointRequest;
use App\Http\Requests\Admin\UpdatePlotPointRequest;
use App\Models\PlotPoint;
use App\Models\Work;
use Illuminate\Http\JsonResponse;

/**
 * The Plan tab's plot points: added on a thread, moved between threads, tied to a chapter or piece, and deleted.
 */
class PlotPointController extends PlanEditController
{
    public function store(StorePlotPointRequest $request, Work $work): JsonResponse
    {
        $data = $request->validated();

        PlotPoint::query()->create([
            'plot_thread_id' => (int) $data['thread'],
            'work_item_id' => isset($data['item']) ? (int) $data['item'] : null,
            'text' => trim($data['text']),
            'position' => (int) PlotPoint::query()->whereIn('plot_thread_id', $work->plotThreads()->select('id'))->max('position') + 1,
        ]);

        return $this->plan($work, 201);
    }

    public function update(UpdatePlotPointRequest $request, Work $work, PlotPoint $point): JsonResponse
    {
        $data = $request->validated();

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

        return $this->plan($work);
    }

    public function destroy(Work $work, PlotPoint $point): JsonResponse
    {
        $point->loadMissing('thread:id,work_id');
        abort_unless($point->thread?->work_id === $work->id, 404);

        $point->delete();

        return $this->plan($work);
    }
}
