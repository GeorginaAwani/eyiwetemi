<?php

namespace App\Actions\Plan;

use App\Models\CharacterLink;

/**
 * A link is removed in both directions at once.
 */
class DeleteCharacterLink
{
    public function handle(CharacterLink $link): void
    {
        CharacterLink::query()->bothWays($link)->delete();
    }
}
