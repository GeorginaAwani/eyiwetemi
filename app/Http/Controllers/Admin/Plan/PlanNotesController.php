<?php

namespace App\Http\Controllers\Admin\Plan;

use App\Actions\Plan\ReplacePlanNotes;
use App\Http\Requests\Admin\UpdatePlanNotesRequest;
use App\Models\Work;
use Illuminate\Http\JsonResponse;

/**
 * The Plan tab's notes for the whole work, cleaned to the plan's own tags before they are kept.
 */
class PlanNotesController extends PlanEditController
{
    public function update(UpdatePlanNotesRequest $request, Work $work, ReplacePlanNotes $replaceNotes): JsonResponse
    {
        $replaceNotes->handle($work, $request->validated()['html'] ?? null);

        return $this->plan($work);
    }
}
