<?php

namespace App\Http\Controllers\Admin\Plan;

use App\Actions\Plan\CreateResearchItem;
use App\Actions\Plan\DeleteResearchItem;
use App\Actions\Plan\UpdateResearchItem;
use App\Http\Requests\Admin\StoreResearchItemRequest;
use App\Http\Requests\Admin\UpdateResearchItemRequest;
use App\Models\ResearchItem;
use App\Models\Work;
use Illuminate\Http\JsonResponse;

/**
 * The Plan tab's research: links, notes, pictures and PDFs, edited and deleted with their uploads, and tied to characters,
 * entries, threads and chapters.
 */
class ResearchController extends PlanEditController
{
    public function store(StoreResearchItemRequest $request, Work $work, CreateResearchItem $createResearch): JsonResponse
    {
        $createResearch->handle($work, $request->validated(), $request->user(), $request->file('file'));

        return $this->plan($work, 201);
    }

    public function update(UpdateResearchItemRequest $request, Work $work, ResearchItem $research, UpdateResearchItem $updateResearch): JsonResponse
    {
        $updateResearch->handle($work, $research, $request->validated());

        return $this->plan($work);
    }

    public function destroy(Work $work, ResearchItem $research, DeleteResearchItem $deleteResearch): JsonResponse
    {
        abort_unless($research->work_id === $work->id, 404);

        $deleteResearch->handle($research);

        return $this->plan($work);
    }
}
