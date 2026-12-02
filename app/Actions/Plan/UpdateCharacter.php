<?php

namespace App\Actions\Plan;

use App\Models\Character;
use App\Support\PlanText;

/**
 * A character's changes, any one field at a time. Only the fields sent are changed.
 */
class UpdateCharacter
{
    /**
     * @param  array{name?: string, typedAs?: string|null, aliases?: array<int, mixed>|null, role?: string|null, notes?: string|null}  $data
     */
    public function handle(Character $character, array $data): Character
    {
        if (array_key_exists('name', $data)) {
            $character->name = trim($data['name']);
        }

        if (array_key_exists('typedAs', $data)) {
            $character->typed_as = PlanText::nullable($data['typedAs']);
        }

        if (array_key_exists('aliases', $data)) {
            $character->aliases = $this->aliases($data['aliases'] ?? []);
        }

        if (array_key_exists('role', $data)) {
            $character->role = PlanText::nullable($data['role']);
        }

        if (array_key_exists('notes', $data)) {
            $character->notes = ['html' => PlanText::notes($data['notes'] ?? '')];
        }

        $character->save();

        return $character;
    }

    /**
     * Trimmed, unique, non-blank aliases; none at all is stored as null.
     *
     * @param  array<int, mixed>  $aliases
     * @return list<string>|null
     */
    private function aliases(array $aliases): ?array
    {
        $names = array_values(array_unique(array_filter(
            array_map(fn (mixed $alias): string => trim((string) $alias), $aliases),
            fn (string $alias): bool => $alias !== '',
        )));

        return $names === [] ? null : $names;
    }
}
