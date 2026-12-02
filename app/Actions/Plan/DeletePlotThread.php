<?php

namespace App\Actions\Plan;

use App\Models\PlotPoint;
use App\Models\PlotThread;
use App\Models\Work;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Its points move to the first thread left; the last thread stays.
 */
class DeletePlotThread
{
    public function handle(Work $work, PlotThread $thread): void
    {
        DB::transaction(function () use ($work, $thread): void {
            $other = $work->plotThreads()->whereKeyNot($thread->id)->orderBy('position')->orderBy('id')->first();

            if ($other === null) {
                throw ValidationException::withMessages(['thread' => 'Keep at least one thread.']);
            }

            PlotPoint::query()->where('plot_thread_id', $thread->id)->update(['plot_thread_id' => $other->id]);
            app(ForgetResearchTies::class)->handle('t', $thread->id);
            $thread->delete();
        });
    }
}
