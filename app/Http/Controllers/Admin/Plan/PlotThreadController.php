<?php

namespace App\Http\Controllers\Admin\Plan;

use App\Actions\Plan\CreatePlotThread;
use App\Actions\Plan\DeletePlotThread;
use App\Actions\Plan\UpdatePlotThread;
use App\Http\Requests\Admin\StorePlotThreadRequest;
use App\Http\Requests\Admin\UpdatePlotThreadRequest;
use App\Models\PlotThread;
use App\Models\Work;
use Illuminate\Http\JsonResponse;

/**
 * The Plan tab's plot threads: added in turn through the six colours, renamed or recoloured, and deleted with their
 * points moved to another thread.
 */
class PlotThreadController extends PlanEditController
{
    public function store(StorePlotThreadRequest $request, Work $work, CreatePlotThread $createThread): JsonResponse
    {
        $createThread->handle($work, $request->validated());

        return $this->plan($work, 201);
    }

    public function update(UpdatePlotThreadRequest $request, Work $work, PlotThread $thread, UpdatePlotThread $updateThread): JsonResponse
    {
        $updateThread->handle($thread, $request->validated());

        return $this->plan($work);
    }

    public function destroy(Work $work, PlotThread $thread, DeletePlotThread $deleteThread): JsonResponse
    {
        abort_unless($thread->work_id === $work->id, 404);

        $deleteThread->handle($work, $thread);

        return $this->plan($work);
    }
}
