<?php

namespace App\Actions\Plan;

use App\Models\Character;
use Illuminate\Support\Facades\DB;

/**
 * Gone with her research ties and her points of view (the chapters keep their place, without a narrator).
 */
class DeleteCharacter
{
    public function handle(Character $character): void
    {
        DB::transaction(function () use ($character): void {
            app(ForgetResearchTies::class)->handle('c', $character->id);
            $character->delete();
        });
    }
}
