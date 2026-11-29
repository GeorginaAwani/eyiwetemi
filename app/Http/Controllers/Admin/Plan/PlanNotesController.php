<?php

namespace App\Http\Controllers\Admin\Plan;

use App\Http\Requests\Admin\UpdatePlanNotesRequest;
use App\Models\Work;
use Illuminate\Http\JsonResponse;

/**
 * The Plan tab's notes for the whole work, cleaned to the plan's own tags before they are kept.
 */
class PlanNotesController extends PlanEditController
{
    public function update(UpdatePlanNotesRequest $request, Work $work): JsonResponse
    {
        $data = $request->validated();

        $work->forceFill(['plan_notes' => ['html' => $this->html($data['html'] ?? '')]])->save();

        return $this->plan($work);
    }
}
