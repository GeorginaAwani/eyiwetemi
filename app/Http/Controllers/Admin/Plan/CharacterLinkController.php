<?php

namespace App\Http\Controllers\Admin\Plan;

use App\Http\Requests\Admin\StoreCharacterLinkRequest;
use App\Http\Requests\Admin\UpdateCharacterLinkRequest;
use App\Models\CharacterLink;
use App\Models\Work;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * The links between characters, kept both ways: a link is added, relabelled or removed in both directions at once.
 */
class CharacterLinkController extends PlanEditController
{
    /**
     * A link is kept both ways, with the same label; a pair that is already linked is left as it is.
     */
    public function store(StoreCharacterLinkRequest $request, Work $work): JsonResponse
    {
        $data = $request->validated();

        $from = (int) $data['character'];
        $to = (int) $data['to'];
        $label = $this->nullable($data['label'] ?? null);

        DB::transaction(function () use ($from, $to, $label): void {
            foreach ([[$from, $to], [$to, $from]] as [$character, $other]) {
                CharacterLink::query()->firstOrCreate(
                    ['character_id' => $character, 'other_character_id' => $other],
                    ['label' => $label],
                );
            }
        });

        return $this->plan($work, 201);
    }

    public function update(UpdateCharacterLinkRequest $request, Work $work, CharacterLink $link): JsonResponse
    {
        $data = $request->validated();

        $this->bothWays($link)->update(['label' => $this->nullable($data['label'])]);

        return $this->plan($work);
    }

    public function destroy(Work $work, CharacterLink $link): JsonResponse
    {
        $link->loadMissing('character:id,work_id');
        abort_unless($link->character?->work_id === $work->id, 404);

        $this->bothWays($link)->delete();

        return $this->plan($work);
    }

    /**
     * Both directions of one link: this row, and the row that points back.
     *
     * @return Builder<CharacterLink>
     */
    private function bothWays(CharacterLink $link): Builder
    {
        return CharacterLink::query()
            ->where(fn (Builder $query) => $query->where('character_id', $link->character_id)->where('other_character_id', $link->other_character_id))
            ->orWhere(fn (Builder $query) => $query->where('character_id', $link->other_character_id)->where('other_character_id', $link->character_id));
    }
}
