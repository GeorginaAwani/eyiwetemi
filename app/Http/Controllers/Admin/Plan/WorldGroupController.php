<?php

namespace App\Http\Controllers\Admin\Plan;

use App\Http\Requests\Admin\DestroyWorldGroupRequest;
use App\Http\Requests\Admin\WorldGroupRequest;
use App\Models\Work;
use App\Models\WorldEntry;
use App\Models\WorldGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The Plan tab's world groups: added, renamed, and deleted with their entries moved to another group.
 */
class WorldGroupController extends PlanEditController
{
    public function store(WorldGroupRequest $request, Work $work): JsonResponse
    {
        $data = $request->validated();

        WorldGroup::query()->create([
            'work_id' => $work->id,
            'name' => trim($data['name']),
            'position' => (int) $work->worldGroups()->max('position') + 1,
        ]);

        return $this->plan($work, 201);
    }

    public function update(WorldGroupRequest $request, Work $work, WorldGroup $group): JsonResponse
    {
        $data = $request->validated();

        $group->update(['name' => trim($data['name'])]);

        return $this->plan($work);
    }

    /**
     * The group's entries move to the chosen group (or the first one left), after its entries.
     */
    public function destroy(DestroyWorldGroupRequest $request, Work $work, WorldGroup $group): JsonResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($work, $group, $data): void {
            $others = $work->worldGroups()->whereKeyNot($group->id)->orderBy('position')->orderBy('id')->get();

            if ($others->isEmpty()) {
                throw ValidationException::withMessages(['group' => 'Keep at least one group.']);
            }

            $target = isset($data['move_to']) ? $others->firstWhere('id', (int) $data['move_to']) : $others->first();

            if ($target === null) {
                throw ValidationException::withMessages(['move_to' => 'Pick another group in this work.']);
            }

            $position = (int) WorldEntry::query()->where('world_group_id', $target->id)->max('position');

            foreach (WorldEntry::query()->where('world_group_id', $group->id)->orderBy('position')->orderBy('id')->get() as $entry) {
                $entry->forceFill(['world_group_id' => $target->id, 'position' => ++$position])->save();
            }

            $group->delete();
        });

        return $this->plan($work);
    }
}
