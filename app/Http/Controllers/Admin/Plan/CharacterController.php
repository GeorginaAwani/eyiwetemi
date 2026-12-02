<?php

namespace App\Http\Controllers\Admin\Plan;

use App\Actions\Plan\CreateCharacter;
use App\Actions\Plan\DeleteCharacter;
use App\Actions\Plan\UpdateCharacter;
use App\Http\Requests\Admin\StoreCharacterRequest;
use App\Http\Requests\Admin\UpdateCharacterRequest;
use App\Models\Character;
use App\Models\Work;
use Illuminate\Http\JsonResponse;

/**
 * The Plan tab's characters: added with their typed form folded from the name, edited, and deleted with their research
 * ties and points of view.
 */
class CharacterController extends PlanEditController
{
    public function store(StoreCharacterRequest $request, Work $work, CreateCharacter $createCharacter): JsonResponse
    {
        $createCharacter->handle($work, $request->validated());

        return $this->plan($work, 201);
    }

    public function update(UpdateCharacterRequest $request, Work $work, Character $character, UpdateCharacter $updateCharacter): JsonResponse
    {
        $updateCharacter->handle($character, $request->validated());

        return $this->plan($work);
    }

    public function destroy(Work $work, Character $character, DeleteCharacter $deleteCharacter): JsonResponse
    {
        abort_unless($character->work_id === $work->id, 404);

        $deleteCharacter->handle($character);

        return $this->plan($work);
    }
}
