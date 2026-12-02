<?php

namespace App\Actions\Plan;

use App\Models\CharacterLink;
use App\Support\PlanText;
use Illuminate\Support\Facades\DB;

/**
 * A link is kept both ways, with the same label; a pair that is already linked is left as it is.
 */
class CreateCharacterLink
{
    /**
     * @param  array{character: int|string, to: int|string, label?: string|null}  $data
     */
    public function handle(array $data): CharacterLink
    {
        $from = (int) $data['character'];
        $to = (int) $data['to'];
        $label = PlanText::nullable($data['label'] ?? null);

        DB::transaction(function () use ($from, $to, $label): void {
            foreach ([[$from, $to], [$to, $from]] as [$character, $other]) {
                CharacterLink::query()->firstOrCreate(
                    ['character_id' => $character, 'other_character_id' => $other],
                    ['label' => $label],
                );
            }
        });

        return CharacterLink::query()
            ->where('character_id', $from)
            ->where('other_character_id', $to)
            ->firstOrFail();
    }
}
