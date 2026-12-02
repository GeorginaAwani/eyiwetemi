<?php

namespace App\Actions\Plan;

use App\Models\Character;
use App\Models\Work;
use App\Support\PlanText;
use Illuminate\Support\Str;

/**
 * A new character, at the end of the work's list. The name the text uses for her is the ASCII form of her name, unless one is given.
 */
class CreateCharacter
{
    /**
     * @param  array{name: string, typedAs?: string|null}  $data
     */
    public function handle(Work $work, array $data): Character
    {
        $name = trim($data['name']);

        return Character::query()->create([
            'work_id' => $work->id,
            'name' => $name,
            'typed_as' => PlanText::nullable($data['typedAs'] ?? null) ?? Str::ascii($name),
            'position' => (int) $work->characters()->max('position') + 1,
        ]);
    }
}
