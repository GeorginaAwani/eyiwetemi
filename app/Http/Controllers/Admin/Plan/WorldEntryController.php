<?php

namespace App\Http\Controllers\Admin\Plan;

use App\Actions\Plan\CreateWorldEntry;
use App\Actions\Plan\DeleteWorldEntry;
use App\Actions\Plan\UpdateWorldEntry;
use App\Http\Requests\Admin\StoreWorldEntryRequest;
use App\Http\Requests\Admin\UpdateWorldEntryRequest;
use App\Models\Work;
use App\Models\WorldEntry;
use Illuminate\Http\JsonResponse;

/**
 * The Plan tab's world entries: added, edited, moved between groups, and deleted with their research ties.
 */
class WorldEntryController extends PlanEditController
{
    public function store(StoreWorldEntryRequest $request, Work $work, CreateWorldEntry $createEntry): JsonResponse
    {
        $createEntry->handle($request->validated());

        return $this->plan($work, 201);
    }

    public function update(UpdateWorldEntryRequest $request, Work $work, WorldEntry $entry, UpdateWorldEntry $updateEntry): JsonResponse
    {
        $updateEntry->handle($entry, $request->validated());

        return $this->plan($work);
    }

    public function destroy(Work $work, WorldEntry $entry, DeleteWorldEntry $deleteEntry): JsonResponse
    {
        $entry->loadMissing('group:id,work_id');
        abort_unless($entry->group?->work_id === $work->id, 404);

        $deleteEntry->handle($entry);

        return $this->plan($work);
    }
}
