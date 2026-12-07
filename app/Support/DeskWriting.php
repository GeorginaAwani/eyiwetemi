<?php

namespace App\Support;

use App\Enums\PublishStatus;
use App\Enums\WorkItemType;
use App\Enums\WorkKind;
use App\Models\Work;
use App\Models\WorkItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;

/**
 * The writing side of the desk: the draft to go back to, the works with a draft being written, and what is
 * scheduled to go out, each with the address of its editor. Every time is West Africa Time.
 *
 * @phpstan-type Cover array{src: string|null, color: string, dark: bool}
 */
class DeskWriting
{
    /**
     * The works with a draft being written: the piece touched last in each, newest first.
     *
     * @return list<array{href: string, title: string, untitled: bool, meta: string}>
     */
    public static function writingNow(int $take = 4): array
    {
        $latest = self::draftItems()
            ->with(['work' => fn (Relation $query) => $query->select(DeskItems::WORK_COLUMNS)])
            ->orderByDesc('draft_saved_at')
            ->orderByDesc('id')
            ->get()
            ->unique('work_id')
            ->take($take)
            ->values();

        $items = DeskItems::itemsByWork($latest->pluck('work_id')->all());

        return $latest->map(function (WorkItem $item) use ($items): array {
            $work = $item->work;
            $unit = DeskItems::unitNumber($work, $item, $items->get($work->id, collect()));

            return [
                'href' => '/works/'.$work->slug,
                'title' => $work->title,
                'untitled' => $work->isUntitled(),
                'meta' => ($unit !== null ? ucfirst($unit).' · ' : '').DeskTime::when($item->draft_saved_at),
            ];
        })->values()->all();
    }

    /**
     * The draft to go back to: the one saved last, whether it is a draft or a published piece with edits not out.
     *
     * @return array{href: string, cover: Cover, kick: string, title: string, untitled: bool, meta: string}|null
     */
    public static function lead(): ?array
    {
        $item = self::draftItems()
            ->with([
                'work' => fn (Relation $query) => $query->select(DeskItems::WORK_COLUMNS)->with('cover'),
                'pieceWork' => fn (Relation $query) => $query->select(['id', 'title', 'untitled_number']),
            ])
            ->orderByDesc('draft_saved_at')
            ->orderByDesc('id')
            ->first();

        if ($item === null) {
            return null;
        }

        $work = $item->work;
        $items = DeskItems::itemsByWork([$work->id])->get($work->id, collect());

        return [
            'href' => self::writePath($work, $item),
            'cover' => WorkPresenter::cover($work),
            'kick' => self::kick($item, $work, $items),
            'title' => $item->title ?: ($item->pieceWork?->title ?? $work->title),
            'untitled' => ! $item->title && ($item->pieceWork ?? $work)->isUntitled(),
            'meta' => ($item->status === PublishStatus::Draft ? 'Draft' : 'Edits not out')
                .' · '.self::wordCount((int) $item->draft_words)
                .' · '.DeskTime::when($item->draft_saved_at),
        ];
    }

    /**
     * The chapter, piece or part a draft is, as the lead names it: a collection piece, a part or a chapter in words,
     * or a single work's kind.
     *
     * @param  Collection<int, WorkItem>  $items
     */
    private static function kick(WorkItem $item, Work $work, Collection $items): string
    {
        if ($work->kind === WorkKind::Collection) {
            return $work->title.', '.WorkPresenter::unit($work).' '.DeskItems::numberOf($item, $items);
        }

        if ($item->type === WorkItemType::Part) {
            return $work->title.', part '.DeskItems::spell(DeskItems::rank($item, $items, [WorkItemType::Part]));
        }

        if ($work->kind === WorkKind::Novel && $item->type === WorkItemType::Chapter) {
            return $work->title.', chapter '.DeskItems::spell(DeskItems::numberOf($item, $items));
        }

        return WorkPresenter::kindLabel($work);
    }

    /**
     * Chapters, pieces and parts with a draft not yet out: drafts, and published ones whose draft was saved after
     * they went live. Items with no saved draft are left out.
     *
     * @return Builder<WorkItem>
     */
    private static function draftItems(): Builder
    {
        return WorkItem::query()
            ->select(DeskItems::ITEM_COLUMNS)
            ->whereNotNull('draft_saved_at')
            ->where(fn (Builder $query) => $query
                ->where('status', PublishStatus::Draft)
                ->orWhere(fn (Builder $query) => $query
                    ->where('status', PublishStatus::Published)
                    ->whereColumn('draft_saved_at', '>', 'live_updated_at')));
    }

    /**
     * What is scheduled to go out from now on: how many, and the soonest three.
     *
     * @return array{count: int, rows: list<array{href: string, label: string, at: string}>}
     */
    public static function scheduled(): array
    {
        $upcoming = WorkItem::query()
            ->where('status', PublishStatus::Scheduled)
            ->where('scheduled_at', '>', now()->utc());

        $soonest = (clone $upcoming)
            ->select(DeskItems::ITEM_COLUMNS)
            ->with(['work' => fn (Relation $query) => $query->select(DeskItems::WORK_COLUMNS)])
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->limit(3)
            ->get();

        $items = DeskItems::itemsByWork($soonest->pluck('work_id')->all());

        return [
            'count' => (clone $upcoming)->count(),
            'rows' => $soonest->map(function (WorkItem $item) use ($items): array {
                $work = $item->work;
                $unit = DeskItems::unitNumber($work, $item, $items->get($work->id, collect()));

                return [
                    'href' => self::writePath($work, $item),
                    'label' => $unit === null ? $work->title : $work->title.', '.$unit,
                    'at' => DeskTime::stamp($item->scheduled_at, false),
                ];
            })->values()->all(),
        ];
    }

    /**
     * "Draft · 1,840 words" wording for the lead's meta.
     */
    private static function wordCount(int $words): string
    {
        return $words === 1 ? '1 word' : number_format($words).' words';
    }

    /**
     * The editor address of a chapter, piece or part.
     */
    private static function writePath(Work $work, WorkItem $item): string
    {
        return '/works/'.$work->slug.'/write/'.$item->id;
    }
}
