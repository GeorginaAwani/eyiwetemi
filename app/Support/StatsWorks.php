<?php

namespace App\Support;

use App\Enums\CollectionKind;
use App\Enums\PublishStatus;
use App\Enums\Visibility;
use App\Enums\WorkItemType;
use App\Enums\WorkKind;
use App\Models\Follow;
use App\Models\Work;
use App\Models\WorkItem;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;

/**
 * The works on the stats page: each public work with its picture, its likes and follows, its counts and series over the
 * range, and its chapters with how far readers go on (the keep-going curve for novels).
 *
 * @phpstan-type Totals array{reads: int, readers: int, finished: int}
 * @phpstan-type Series array{reads: list<int>, readers: list<int>, finished: list<int>}
 * @phpstan-type Entry array{current: Totals, previous: Totals, series: Series}
 */
class StatsWorks
{
    /**
     * Every public work with what the page draws about it, the picture and the counts of likes and follows.
     *
     * @return Collection<int, Work>
     */
    public static function publicWorks(): Collection
    {
        return Work::query()
            ->where('visibility', Visibility::Public)
            ->with([
                'cover',
                'items' => fn (Relation $query) => $query
                    ->whereIn('type', [WorkItemType::Chapter, WorkItemType::Piece])
                    ->whereIn('status', [PublishStatus::Published, PublishStatus::Unpublished])
                    ->select(['id', 'work_id', 'type', 'position', 'title', 'status', 'published_at']),
            ])
            ->get(['id', 'title', 'untitled_number', 'slug', 'kind', 'collection_kind', 'cover_media_id', 'cover_color', 'likes_count']);
    }

    /**
     * How many readers follow each work, keyed by work id.
     *
     * @param  Collection<int, Work>  $works
     * @return array<int, int>
     */
    public static function followCounts(Collection $works): array
    {
        return Follow::query()
            ->where('followable_type', (new Work)->getMorphClass())
            ->whereIn('followable_id', $works->pluck('id')->all())
            ->groupBy('followable_id')
            ->selectRaw('followable_id, count(*) as total')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $row): array => [(int) $row->followable_id => (int) $row->total])
            ->all();
    }

    /**
     * One work's row for the page: its counts over the range, its series, and its chapters with the keep-going curve for novels.
     *
     * @param  Entry  $entry
     * @param  array<int, Totals>  $chapters
     * @return array{slug: string, title: string, kind: string, cover: array{src: string|null, color: string, dark: bool}, likes: int, follows: int, reads: int, readers: int, finished: int, before: int|null, series: Series, multi: bool, keep: list<float>|null, chapters: list<array{no: int, title: string, reads: int, fin: int}>|null}
     */
    public static function workRow(Work $work, array $entry, bool $hasPrevious, array $chapters, int $follows): array
    {
        $published = self::publishedItems($work);
        $multi = $published->count() > 1;

        return [
            'slug' => $work->slug,
            'title' => $work->title,
            'kind' => self::kindLabel($work),
            'cover' => WorkPresenter::cover($work),
            'likes' => (int) $work->likes_count,
            'follows' => $follows,
            'reads' => $entry['current']['reads'],
            'readers' => $entry['current']['readers'],
            'finished' => $entry['current']['finished'],
            'before' => $hasPrevious ? $entry['previous']['reads'] : null,
            'series' => $entry['series'],
            'multi' => $multi,
            'keep' => $multi && $work->kind === WorkKind::Novel ? self::keepCurve($published, $chapters) : null,
            'chapters' => $multi ? self::chapterRows($work, $published, $chapters) : null,
        ];
    }

    /**
     * The share of the first chapter's readers still reading each chapter in reading order, as percentages to one decimal.
     * Null when the first chapter had no readers in the range, since there is then nothing to compare with.
     *
     * @param  Collection<int, WorkItem>  $published
     * @param  array<int, Totals>  $chapters
     * @return list<float>|null
     */
    private static function keepCurve(Collection $published, array $chapters): ?array
    {
        $firstReaders = $chapters[$published->first()->id]['readers'] ?? 0;

        if ($firstReaders === 0) {
            return null;
        }

        return $published
            ->map(fn (WorkItem $item): float => round(($chapters[$item->id]['readers'] ?? 0) / $firstReaders * 100, 1))
            ->values()
            ->all();
    }

    /**
     * The published chapters or pieces, newest first, with their reading number, title, reads and share finished.
     *
     * @param  Collection<int, WorkItem>  $published
     * @param  array<int, Totals>  $chapters
     * @return list<array{no: int, title: string, reads: int, fin: int}>
     */
    private static function chapterRows(Work $work, Collection $published, array $chapters): array
    {
        $numbers = self::numbersOf($work);

        return $published
            ->reverse()
            ->values()
            ->map(function (WorkItem $item) use ($numbers, $chapters): array {
                $totals = $chapters[$item->id] ?? ['reads' => 0, 'readers' => 0, 'finished' => 0];

                return [
                    'no' => $numbers[$item->id],
                    'title' => (string) $item->title,
                    'reads' => $totals['reads'],
                    'fin' => $totals['reads'] > 0 ? (int) round($totals['finished'] / $totals['reads'] * 100) : 0,
                ];
            })
            ->all();
    }

    /**
     * The published chapters or pieces of a work, in reading order.
     *
     * @return Collection<int, WorkItem>
     */
    public static function publishedItems(Work $work): Collection
    {
        return $work->items
            ->filter(fn (WorkItem $item): bool => $item->status === PublishStatus::Published && $item->published_at !== null)
            ->values();
    }

    /**
     * The reading number of each chapter or piece a work's items list (chapters and pieces, parts left out), keyed by item id.
     *
     * @return array<int, int>
     */
    public static function numbersOf(Work $work): array
    {
        return $work->items
            ->values()
            ->mapWithKeys(fn (WorkItem $item, int $index): array => [$item->id => $index + 1])
            ->all();
    }

    /**
     * What a work is called on the page: a novel, a short story, a poem, an essay, or a poetry, story or essay collection.
     */
    private static function kindLabel(Work $work): string
    {
        return match ($work->kind) {
            WorkKind::Novel => 'Novel',
            WorkKind::Story => 'Short story',
            WorkKind::Poem => 'Poem',
            WorkKind::Essay => 'Essay',
            WorkKind::Collection => match ($work->collection_kind) {
                CollectionKind::Poem => 'Poetry collection',
                CollectionKind::Essay => 'Essay collection',
                default => 'Story collection',
            },
        };
    }
}
