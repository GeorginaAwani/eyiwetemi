<?php

namespace App\Actions\Plan;

use App\Models\WorldGroup;

/**
 * A world group, renamed.
 */
class UpdateWorldGroup
{
    /**
     * @param  array{name: string}  $data
     */
    public function handle(WorldGroup $group, array $data): WorldGroup
    {
        $group->update(['name' => trim($data['name'])]);

        return $group;
    }
}
