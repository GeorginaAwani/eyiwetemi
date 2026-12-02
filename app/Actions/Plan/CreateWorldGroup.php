<?php

namespace App\Actions\Plan;

use App\Models\Work;
use App\Models\WorldGroup;

/**
 * A new world group, after the work's others.
 */
class CreateWorldGroup
{
    /**
     * @param  array{name: string}  $data
     */
    public function handle(Work $work, array $data): WorldGroup
    {
        return WorldGroup::query()->create([
            'work_id' => $work->id,
            'name' => trim($data['name']),
            'position' => (int) $work->worldGroups()->max('position') + 1,
        ]);
    }
}
