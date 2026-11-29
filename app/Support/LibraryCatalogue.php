<?php

namespace App\Support;

use App\Enums\WorkKind;
use App\Models\Work;
use App\Models\WorkItem;
use Illuminate\Support\Collection;

/**
 * What the Library is built from, as SiteCache keeps it: every listed work with its chapters or pieces, and the text
 * of each piece of a story, poem or essay (the only kinds that show an excerpt or a stanza). A novel's or collection's
 * texts are left out, as its rows never show them. Nothing per reader and nothing the clock decides is kept here.
 */
class LibraryCatalogue
{
    /**
     * @return array{works: Collection<int, Work>, bodies: array<int, array<string, mixed>|null>}
     */
    public static function compute(): array
    {
        $works = WorkPresenter::query()->get()->values();

        $itemIds = $works
            ->reject(fn (Work $work): bool => in_array($work->kind, [WorkKind::Novel, WorkKind::Collection], true))
            ->flatMap(fn (Work $work): array => $work->items->pluck('id')->all())
            ->values()
            ->all();

        return [
            'works' => $works,
            'bodies' => $itemIds === [] ? [] : WorkItem::query()->whereKey($itemIds)->get(['id', 'live_body'])->pluck('live_body', 'id')->all(),
        ];
    }
}
