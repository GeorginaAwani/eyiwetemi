<?php

namespace App\Support;

use App\Models\Comment;
use App\Models\Work;
use App\Models\WorkItem;
use Illuminate\Support\Collection;

/**
 * Where a comment or note sits: the title and the line under it, the number of its chapter or piece, and what kind of
 * work it is.
 */
class CommentPlaces
{
    /** Columns of a work's chapters and pieces the inbox reads. */
    private const ITEM_COLUMNS = ['id', 'work_id', 'type', 'position', 'status', 'title'];

    /**
     * The itemised chapters and pieces of the given works, in reading order, keyed by work id.
     *
     * @param  list<int|string>  $workIds
     * @return Collection<int|string, Collection<int, WorkItem>>
     */
    public static function itemsByWork(array $workIds): Collection
    {
        return WorkItem::query()
            ->whereIn('work_id', $workIds)
            ->orderBy('position')
            ->get(self::ITEM_COLUMNS)
            ->groupBy('work_id');
    }

    /**
     * The place a comment or note is on, as its title: the chapter or piece's own title, or its number, or the work's title.
     */
    public static function placeTitle(Work $work, ?WorkItem $item, Collection $items): string
    {
        if ($item === null || $work->kind->isSingle()) {
            return $work->title;
        }

        if (filled($item->title)) {
            return $item->title;
        }

        $unit = DeskItems::unitNumber($work, $item, $items);

        return $unit === null ? $work->title : ucfirst($unit);
    }

    /**
     * The line under a place's title: the work, and the chapter or piece's number when it has its own title.
     */
    public static function placeSub(Work $work, ?WorkItem $item, Collection $items): string
    {
        if ($item === null || $work->kind->isSingle()) {
            return self::kindLabel($work);
        }

        if (blank($item->title)) {
            return $work->title;
        }

        $unit = DeskItems::unitNumber($work, $item, $items);

        return $unit === null ? $work->title : $work->title.' · '.ucfirst($unit);
    }

    /**
     * "Novel", "Short story", "Poem", "Collection": the work's kind, as WorksAdmin names it.
     */
    private static function kindLabel(Work $work): string
    {
        return explode(' · ', WorksAdmin::sub($work))[0];
    }

    /**
     * The word a chapter or piece goes by in "On the whole chapter": a poem, a story, an essay, or a chapter for a novel.
     */
    public static function unitWord(Work $work): string
    {
        return $work->kind->isSingle() ? $work->kind->value : strtolower(WorkPresenter::unit($work));
    }
}
