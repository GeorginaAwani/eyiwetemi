<?php

namespace App\Http\Controllers\Admin\Plan;

use App\Http\Requests\Admin\StoreWorldEntryRequest;
use App\Http\Requests\Admin\UpdateWorldEntryRequest;
use App\Models\Work;
use App\Models\WorldEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The Plan tab's world entries: added, edited, moved between groups, and deleted with their research ties.
 */
class WorldEntryController extends PlanEditController
{
    public function store(StoreWorldEntryRequest $request, Work $work): JsonResponse
    {
        $data = $request->validated();

        $group = (int) $data['group'];
        $name = trim($data['name']);

        WorldEntry::query()->create([
            'world_group_id' => $group,
            'name' => $name,
            'typed_as' => Str::ascii($name),
            'position' => (int) WorldEntry::query()->where('world_group_id', $group)->max('position') + 1,
        ]);

        return $this->plan($work, 201);
    }

    public function update(UpdateWorldEntryRequest $request, Work $work, WorldEntry $entry): JsonResponse
    {
        $data = $request->validated();

        if (array_key_exists('name', $data)) {
            $entry->name = trim($data['name']);
        }

        if (array_key_exists('typedAs', $data)) {
            $entry->typed_as = $this->nullable($data['typedAs']);
        }

        if (array_key_exists('description', $data)) {
            $entry->description = $this->nullable($data['description']);
        }

        if (array_key_exists('notes', $data)) {
            $entry->notes = ['html' => $this->html($data['notes'] ?? '')];
        }

        if (array_key_exists('group', $data) && (int) $data['group'] !== $entry->world_group_id) {
            $entry->world_group_id = (int) $data['group'];
            $entry->position = (int) WorldEntry::query()->where('world_group_id', $entry->world_group_id)->max('position') + 1;
        }

        $entry->save();

        return $this->plan($work);
    }

    public function destroy(Work $work, WorldEntry $entry): JsonResponse
    {
        $entry->loadMissing('group:id,work_id');
        abort_unless($entry->group?->work_id === $work->id, 404);

        DB::transaction(function () use ($entry): void {
            $this->forgetTies('e', $entry->id);
            $entry->delete();
        });

        return $this->plan($work);
    }
}
