<?php

namespace App\Actions\Plan;

use App\Models\ResearchTie;
use App\Support\PlanPage;

/**
 * The research ties that point at a character, entry, thread or chapter being deleted: they go with it.
 */
class ForgetResearchTies
{
    /**
     * @param  string  $prefix  one of the tie prefixes: c, e, t or i
     */
    public function handle(string $prefix, int $id): void
    {
        ResearchTie::query()
            ->where('tieable_type', PlanPage::tieTypes()[$prefix])
            ->where('tieable_id', $id)
            ->delete();
    }
}
