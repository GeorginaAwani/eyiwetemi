<?php

namespace App\Actions\Plan;

use App\Models\WorldEntry;
use App\Support\PlanText;

/**
 * A world entry's changes, any one field at a time. Moving it to another group puts it at the end of that group.
 */
class UpdateWorldEntry
{
    /**
     * @param  array{name?: string, typedAs?: string|null, description?: string|null, notes?: string|null, group?: int|string}  $data
     */
    public function handle(WorldEntry $entry, array $data): WorldEntry
    {
        if (array_key_exists('name', $data)) {
            $entry->name = trim($data['name']);
        }

        if (array_key_exists('typedAs', $data)) {
            $entry->typed_as = PlanText::nullable($data['typedAs']);
        }

        if (array_key_exists('description', $data)) {
            $entry->description = PlanText::nullable($data['description']);
        }

        if (array_key_exists('notes', $data)) {
            $entry->notes = ['html' => PlanText::notes($data['notes'] ?? '')];
        }

        if (array_key_exists('group', $data) && (int) $data['group'] !== $entry->world_group_id) {
            $entry->world_group_id = (int) $data['group'];
            $entry->position = (int) WorldEntry::query()->where('world_group_id', $entry->world_group_id)->max('position') + 1;
        }

        $entry->save();

        return $entry;
    }
}
