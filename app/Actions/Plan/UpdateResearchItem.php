<?php

namespace App\Actions\Plan;

use App\Models\ResearchItem;
use App\Models\Work;
use App\Models\WorldEntry;
use App\Support\PlanPage;
use App\Support\PlanText;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A research item's changes, any one field at a time. Ties are replaced as a whole when sent; the ones that point outside
 * this work are refused before anything changes.
 */
class UpdateResearchItem
{
    /**
     * @param  array{title?: string|null, url?: string, note?: string|null, ties?: list<string>}  $data
     */
    public function handle(Work $work, ResearchItem $research, array $data): ResearchItem
    {
        $targets = array_key_exists('ties', $data) ? $this->tieTargets($work, $data['ties']) : null;

        DB::transaction(function () use ($research, $data, $targets): void {
            if (array_key_exists('title', $data)) {
                $research->title = PlanText::nullable($data['title']);
            }

            if (array_key_exists('url', $data)) {
                $research->url = $data['url'];
            }

            if (array_key_exists('note', $data)) {
                $research->note = PlanText::nullable($data['note']);
            }

            $research->save();

            if ($targets !== null) {
                $research->ties()->delete();

                foreach ($targets as $target) {
                    $research->ties()->create($target);
                }
            }
        });

        return $research;
    }

    /**
     * Research ties as rows, each id checked to belong to this work.
     *
     * @param  list<string>  $ties
     * @return list<array{tieable_type: string, tieable_id: int}>
     */
    private function tieTargets(Work $work, array $ties): array
    {
        $ids = static fn ($query): array => $query->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $owned = [
            'c' => $ids($work->characters()),
            'e' => $ids(WorldEntry::query()->whereIn('world_group_id', $work->worldGroups()->select('id'))),
            't' => $ids($work->plotThreads()),
            'i' => $ids($work->items()),
        ];
        $types = PlanPage::tieTypes();
        $targets = [];

        foreach (array_unique($ties) as $tie) {
            [$prefix, $id] = explode(':', $tie, 2);

            if (! in_array((int) $id, $owned[$prefix], true)) {
                throw ValidationException::withMessages(['ties' => 'One of those isn’t in this work.']);
            }

            $targets[] = ['tieable_type' => $types[$prefix], 'tieable_id' => (int) $id];
        }

        return $targets;
    }
}
