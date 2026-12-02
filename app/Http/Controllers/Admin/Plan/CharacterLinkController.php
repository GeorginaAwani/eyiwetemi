<?php

namespace App\Http\Controllers\Admin\Plan;

use App\Actions\Plan\CreateCharacterLink;
use App\Actions\Plan\DeleteCharacterLink;
use App\Actions\Plan\UpdateCharacterLink;
use App\Http\Requests\Admin\StoreCharacterLinkRequest;
use App\Http\Requests\Admin\UpdateCharacterLinkRequest;
use App\Models\CharacterLink;
use App\Models\Work;
use Illuminate\Http\JsonResponse;

/**
 * The links between characters, kept both ways: a link is added, relabelled or removed in both directions at once.
 */
class CharacterLinkController extends PlanEditController
{
    public function store(StoreCharacterLinkRequest $request, Work $work, CreateCharacterLink $createLink): JsonResponse
    {
        $createLink->handle($request->validated());

        return $this->plan($work, 201);
    }

    public function update(UpdateCharacterLinkRequest $request, Work $work, CharacterLink $link, UpdateCharacterLink $updateLink): JsonResponse
    {
        $updateLink->handle($link, $request->validated());

        return $this->plan($work);
    }

    public function destroy(Work $work, CharacterLink $link, DeleteCharacterLink $deleteLink): JsonResponse
    {
        $link->loadMissing('character:id,work_id');
        abort_unless($link->character?->work_id === $work->id, 404);

        $deleteLink->handle($link);

        return $this->plan($work);
    }
}
