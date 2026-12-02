<?php

namespace App\Http\Controllers\Admin\Plan;

use App\Actions\Plan\CreateWorldGroup;
use App\Actions\Plan\DeleteWorldGroup;
use App\Actions\Plan\UpdateWorldGroup;
use App\Http\Requests\Admin\DestroyWorldGroupRequest;
use App\Http\Requests\Admin\WorldGroupRequest;
use App\Models\Work;
use App\Models\WorldGroup;
use Illuminate\Http\JsonResponse;

/**
 * The Plan tab's world groups: added, renamed, and deleted with their entries moved to another group.
 */
class WorldGroupController extends PlanEditController
{
    public function store(WorldGroupRequest $request, Work $work, CreateWorldGroup $createGroup): JsonResponse
    {
        $createGroup->handle($work, $request->validated());

        return $this->plan($work, 201);
    }

    public function update(WorldGroupRequest $request, Work $work, WorldGroup $group, UpdateWorldGroup $updateGroup): JsonResponse
    {
        $updateGroup->handle($group, $request->validated());

        return $this->plan($work);
    }

    public function destroy(DestroyWorldGroupRequest $request, Work $work, WorldGroup $group, DeleteWorldGroup $deleteGroup): JsonResponse
    {
        $data = $request->validated();

        $deleteGroup->handle($work, $group, isset($data['move_to']) ? (int) $data['move_to'] : null);

        return $this->plan($work);
    }
}
