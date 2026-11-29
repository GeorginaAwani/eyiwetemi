<?php

namespace App\Http\Controllers\Admin\Plan;

use App\Http\Requests\Admin\StoreCharacterRequest;
use App\Http\Requests\Admin\UpdateCharacterRequest;
use App\Models\Character;
use App\Models\Work;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The Plan tab's characters: added with their typed form folded from the name, edited, and deleted with their research
 * ties and points of view.
 */
class CharacterController extends PlanEditController
{
    public function store(StoreCharacterRequest $request, Work $work): JsonResponse
    {
        $data = $request->validated();
        $name = trim($data['name']);

        Character::query()->create([
            'work_id' => $work->id,
            'name' => $name,
            'typed_as' => $this->nullable($data['typedAs'] ?? null) ?? Str::ascii($name),
            'position' => (int) $work->characters()->max('position') + 1,
        ]);

        return $this->plan($work, 201);
    }

    public function update(UpdateCharacterRequest $request, Work $work, Character $character): JsonResponse
    {
        $data = $request->validated();

        if (array_key_exists('name', $data)) {
            $character->name = trim($data['name']);
        }

        if (array_key_exists('typedAs', $data)) {
            $character->typed_as = $this->nullable($data['typedAs']);
        }

        if (array_key_exists('aliases', $data)) {
            $character->aliases = $this->aliases($data['aliases'] ?? []);
        }

        if (array_key_exists('role', $data)) {
            $character->role = $this->nullable($data['role']);
        }

        if (array_key_exists('notes', $data)) {
            $character->notes = ['html' => $this->html($data['notes'] ?? '')];
        }

        $character->save();

        return $this->plan($work);
    }

    /**
     * Gone with her research ties and her points of view (the chapters keep their place, without a narrator).
     */
    public function destroy(Work $work, Character $character): JsonResponse
    {
        abort_unless($character->work_id === $work->id, 404);

        DB::transaction(function () use ($character): void {
            $this->forgetTies('c', $character->id);
            $character->delete();
        });

        return $this->plan($work);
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
