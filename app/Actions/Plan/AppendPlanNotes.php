<?php

namespace App\Actions\Plan;

use App\Models\Work;
use App\Support\PlanText;

/**
 * Notes added after the ones the plan already has, cleaned to the plan's own tags like every other save.
 */
class AppendPlanNotes
{
    public function handle(Work $work, string $html): void
    {
        $existing = PlanText::storedHtml($work->plan_notes);

        $work->forceFill(['plan_notes' => ['html' => PlanText::notes($existing.$html)]])->save();
    }
}
