<?php

namespace App\Actions\Plan;

use App\Models\Work;
use App\Models\WorldEntry;
use App\Models\WorldGroup;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The group's entries move to the chosen group (or the first one left), after its entries.
 */
class DeleteWorldGroup
{
    public function handle(Work $work, WorldGroup $group, ?int $moveTo = null): void
    {
        DB::transaction(function () use ($work, $group, $moveTo): void {
            $others = $work->worldGroups()->whereKeyNot($group->id)->orderBy('position')->orderBy('id')->get();

            if ($others->isEmpty()) {
                throw ValidationException::withMessages(['group' => 'Keep at least one group.']);
            }

            $target = $moveTo !== null ? $others->firstWhere('id', $moveTo) : $others->first();

            if ($target === null) {
                throw ValidationException::withMessages(['move_to' => 'Pick another group in this work.']);
            }

            $position = (int) WorldEntry::query()->where('world_group_id', $target->id)->max('position');

            foreach (WorldEntry::query()->where('world_group_id', $group->id)->orderBy('position')->orderBy('id')->get() as $entry) {
                $entry->forceFill(['world_group_id' => $target->id, 'position' => ++$position])->save();
            }

            $group->delete();
        });
    }
}
