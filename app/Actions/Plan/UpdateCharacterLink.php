<?php

namespace App\Actions\Plan;

use App\Models\CharacterLink;
use App\Support\PlanText;

/**
 * A link is relabelled in both directions at once.
 */
class UpdateCharacterLink
{
    /**
     * @param  array{label: string|null}  $data
     */
    public function handle(CharacterLink $link, array $data): CharacterLink
    {
        CharacterLink::query()->bothWays($link)->update(['label' => PlanText::nullable($data['label'])]);

        return $link->refresh();
    }
}
