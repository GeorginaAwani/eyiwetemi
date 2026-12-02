<?php

namespace App\Http\Controllers\Admin\Plan;

use App\Actions\Plan\CreatePlotPoint;
use App\Actions\Plan\DeletePlotPoint;
use App\Actions\Plan\UpdatePlotPoint;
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
    public function store(StorePlotPointRequest $request, Work $work, CreatePlotPoint $createPoint): JsonResponse
    {
        $createPoint->handle($work, $request->validated());

        return $this->plan($work, 201);
    }

    public function update(UpdatePlotPointRequest $request, Work $work, PlotPoint $point, UpdatePlotPoint $updatePoint): JsonResponse
    {
        $updatePoint->handle($point, $request->validated());

        return $this->plan($work);
    }

    public function destroy(Work $work, PlotPoint $point, DeletePlotPoint $deletePoint): JsonResponse
    {
        $point->loadMissing('thread:id,work_id');
        abort_unless($point->thread?->work_id === $work->id, 404);

        $deletePoint->handle($point);

        return $this->plan($work);
    }
}
