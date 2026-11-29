<?php

namespace App\Http\Controllers\Admin\Plan;

use App\Http\Requests\Admin\StorePlotThreadRequest;
use App\Http\Requests\Admin\UpdatePlotThreadRequest;
use App\Models\PlotPoint;
use App\Models\PlotThread;
use App\Models\Work;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The Plan tab's plot threads: added in turn through the six colours, renamed or recoloured, and deleted with their
 * points moved to another thread.
 */
class PlotThreadController extends PlanEditController
{
    /**
     * Each new thread takes the next colour in turn.
     */
    public function store(StorePlotThreadRequest $request, Work $work): JsonResponse
    {
        $data = $request->validated();

        PlotThread::query()->create([
            'work_id' => $work->id,
            'name' => trim($data['name']),
            'colour' => $work->plotThreads()->count() % 6,
            'position' => (int) $work->plotThreads()->max('position') + 1,
        ]);

        return $this->plan($work, 201);
    }

    public function update(UpdatePlotThreadRequest $request, Work $work, PlotThread $thread): JsonResponse
    {
        $data = $request->validated();

        if (array_key_exists('name', $data)) {
            $thread->name = trim($data['name']);
        }

        if (array_key_exists('colour', $data)) {
            $thread->colour = (int) $data['colour'];
        }

        $thread->save();

        return $this->plan($work);
    }

    /**
     * Its points move to the first thread left; the last thread stays.
     */
    public function destroy(Work $work, PlotThread $thread): JsonResponse
    {
        abort_unless($thread->work_id === $work->id, 404);

        DB::transaction(function () use ($work, $thread): void {
            $other = $work->plotThreads()->whereKeyNot($thread->id)->orderBy('position')->orderBy('id')->first();

            if ($other === null) {
                throw ValidationException::withMessages(['thread' => 'Keep at least one thread.']);
            }

            PlotPoint::query()->where('plot_thread_id', $thread->id)->update(['plot_thread_id' => $other->id]);
            $this->forgetTies('t', $thread->id);
            $thread->delete();
        });

        return $this->plan($work);
    }
}
