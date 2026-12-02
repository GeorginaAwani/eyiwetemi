<?php

namespace App\Http\Controllers\Admin\Plan;

use App\Http\Controllers\Controller;
use App\Models\Work;
use App\Support\PlanPage;
use Illuminate\Http\JsonResponse;

/**
 * The Plan tab's edits share what they answer with: every change answers with the whole plan. The writing itself is in
 * App\Actions\Plan, which the MCP tools use as well.
 */
abstract class PlanEditController extends Controller
{
    protected function plan(Work $work, int $status = 200): JsonResponse
    {
        return response()->json(['plan' => PlanPage::props($work)], $status);
    }
}
