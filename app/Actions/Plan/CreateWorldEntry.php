<?php

namespace App\Actions\Plan;

use App\Models\WorldEntry;
use Illuminate\Support\Str;

/**
 * A new world entry, at the end of its group. The name the text uses for it is the ASCII form of its name.
 */
class CreateWorldEntry
{
    /**
     * @param  array{group: int|string, name: string}  $data
     */
    public function handle(array $data): WorldEntry
    {
        $group = (int) $data['group'];
        $name = trim($data['name']);

        return WorldEntry::query()->create([
            'world_group_id' => $group,
            'name' => $name,
            'typed_as' => Str::ascii($name),
            'position' => (int) WorldEntry::query()->where('world_group_id', $group)->max('position') + 1,
        ]);
    }
}
