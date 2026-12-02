<?php

namespace App\Actions\Plan;

use App\Models\Work;
use App\Support\PlanText;

/**
 * The plan's notes for the whole work, replaced, and cleaned to the plan's own tags before they are kept.
 */
class ReplacePlanNotes
{
    public function handle(Work $work, ?string $html): void
    {
        $work->forceFill(['plan_notes' => ['html' => PlanText::notes($html)]])->save();
    }
}
