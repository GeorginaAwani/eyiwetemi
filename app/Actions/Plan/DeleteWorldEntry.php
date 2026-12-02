<?php

namespace App\Actions\Plan;

use App\Models\WorldEntry;
use Illuminate\Support\Facades\DB;

/**
 * Gone with its research ties.
 */
class DeleteWorldEntry
{
    public function handle(WorldEntry $entry): void
    {
        DB::transaction(function () use ($entry): void {
            app(ForgetResearchTies::class)->handle('e', $entry->id);
            $entry->delete();
        });
    }
}
