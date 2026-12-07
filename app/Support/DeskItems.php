<?php

namespace App\Support;

use App\Enums\WorkItemType;
use App\Enums\WorkKind;
use App\Models\Work;
use App\Models\WorkItem;
use Illuminate\Support\Collection;
use NumberFormatter;

/**
 * The chapters and pieces the desk names and numbers: the columns it reads of them and of their works, their reading
 * order, and each one's number among its work's chapters and pieces, in figures or in words.
 */
class DeskItems
{
    /** Columns of a work the desk reads: its address, title, kind and picture. */
    public const WORK_COLUMNS = ['id', 'title', 'untitled_number', 'slug', 'kind', 'collection_kind', 'cover_media_id', 'cover_color'];

    /** Columns of a chapter, piece or part the desk reads. */
    public const ITEM_COLUMNS = ['id', 'work_id', 'piece_work_id', 'type', 'position', 'title', 'status', 'draft_words', 'draft_saved_at', 'scheduled_at'];

    /** Words for 0 to 19, used when intl is not installed. */
    private const ONES = ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];

    /** Tens words for 20 to 90, used when intl is not installed. */
    private const TENS = [2 => 'twenty', 3 => 'thirty', 4 => 'forty', 5 => 'fifty', 6 => 'sixty', 7 => 'seventy', 8 => 'eighty', 9 => 'ninety'];

    /**
     * The chapters, pieces and parts of the given works in reading order, keyed by work id.
     *
     * @param  array<int, int|string>  $workIds
     * @return Collection<int|string, Collection<int, WorkItem>>
     */
    public static function itemsByWork(array $workIds): Collection
    {
        return WorkItem::query()
            ->whereIn('work_id', $workIds)
            ->orderBy('position')
            ->get(['id', 'work_id', 'type', 'position'])
            ->groupBy('work_id');
    }

    /**
     * "chapter 7" or "poem 13" for a chapter or piece of a novel or collection, or null for anything else.
     *
     * @param  Collection<int, WorkItem>  $items
     */
    public static function unitNumber(Work $work, WorkItem $item, Collection $items): ?string
    {
        if (! in_array($work->kind, [WorkKind::Novel, WorkKind::Collection], true) || $item->type === WorkItemType::Part) {
            return null;
        }

        return WorkPresenter::unit($work).' '.self::numberOf($item, $items);
    }

    /**
     * The number of a chapter or piece among its work's chapters and pieces, parts left out.
     *
     * @param  Collection<int, WorkItem>  $items
     */
    public static function numberOf(WorkItem $item, Collection $items): int
    {
        return self::rank($item, $items, [WorkItemType::Chapter, WorkItemType::Piece]);
    }

    /**
     * The item's place among the items of the given types, counted from one.
     *
     * @param  Collection<int, WorkItem>  $items
     * @param  list<WorkItemType>  $types
     */
    public static function rank(WorkItem $item, Collection $items, array $types): int
    {
        $index = $items
            ->filter(fn (WorkItem $sibling): bool => in_array($sibling->type, $types, true))
            ->values()
            ->search(fn (WorkItem $sibling): bool => (int) $sibling->id === (int) $item->id);

        return $index === false ? 1 : $index + 1;
    }

    /**
     * Whether a work has more than one chapter or piece to tell apart.
     *
     * @param  Collection<int, WorkItem>  $items
     */
    public static function hasSeveralNumbered(Collection $items): bool
    {
        return $items
            ->filter(fn (WorkItem $item): bool => in_array($item->type, [WorkItemType::Chapter, WorkItemType::Piece], true))
            ->count() > 1;
    }

    /**
     * A chapter or piece number in words: "eight", "twenty-one".
     */
    public static function spell(int $number): string
    {
        $spelled = extension_loaded('intl')
            ? (new NumberFormatter('en', NumberFormatter::SPELLOUT))->format($number)
            : false;

        return $spelled !== false ? $spelled : self::spellSmall($number);
    }

    /**
     * Words for numbers up to 999, for when intl is not installed.
     */
    private static function spellSmall(int $number): string
    {
        if ($number < 20) {
            return self::ONES[$number] ?? (string) $number;
        }

        if ($number < 100) {
            return self::TENS[intdiv($number, 10)].($number % 10 !== 0 ? '-'.self::ONES[$number % 10] : '');
        }

        if ($number < 1000) {
            return self::ONES[intdiv($number, 100)].' hundred'.($number % 100 !== 0 ? ' '.self::spellSmall($number % 100) : '');
        }

        return (string) $number;
    }
}
