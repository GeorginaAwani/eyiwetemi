<?php

namespace App\Support;

use App\Enums\CommentAudience;
use App\Enums\CommentKind;
use App\Enums\CommentStatus;
use App\Enums\WorkItemType;
use App\Models\Comment;
use App\Models\Work;
use App\Models\WorkItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The reviewers' tab of the comments inbox: reviewers' notes grouped by chapter or piece (book notes by work), open and done
 * apart, each note with the words it sits on. Shapes are what the Comments page draws.
 */
class CommentReviewers
{
    /**
     * The reviewers' notes grouped by chapter or piece (book notes by work), open and done apart, newest place first.
     * Within a place, marks come in the order of the text, then the comments on the whole piece, newest first.
     *
     * @return array{open: list<array<string, mixed>>, done: list<array<string, mixed>>, hits: int|null}
     */
    public static function reviewerGroups(?string $slug, ?string $who, ?string $search): array
    {
        $notes = self::reviewNotes($slug, $who, $search)
            ->with(['user:id,name,username,avatar_seed', 'replies.user:id,name,username,avatar_seed,role', 'work.cover', 'work.series'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $itemsByWork = CommentPlaces::itemsByWork($notes->pluck('work_id')->unique()->values()->all());
        $bodies = WorkItem::query()
            ->whereIn('id', $notes->pluck('work_item_id')->filter()->unique()->values()->all())
            ->get(['id', 'draft_body'])
            ->pluck('draft_body', 'id');

        return [
            'open' => self::noteGroups($notes->filter(fn (Comment $note): bool => $note->status === CommentStatus::Open), $itemsByWork, $bodies),
            'done' => self::noteGroups($notes->reject(fn (Comment $note): bool => $note->status === CommentStatus::Open), $itemsByWork, $bodies),
            'hits' => $search === null ? null : $notes->count(),
        ];
    }

    /**
     * One reviewer note as the notes list draws it, with its place in the text and its replies.
     *
     * @return array<string, mixed>
     */
    public static function note(Comment $note): array
    {
        $note->loadMissing(['user:id,name,username,avatar_seed,role', 'replies.user:id,name,username,avatar_seed,role', 'work.cover', 'work.series', 'workItem']);

        return self::noteShape($note, $note->workItem?->draft_body, $note->work);
    }

    /**
     * The open reviewer notes on one chapter or piece, oldest first, as the writing screen marks them: each note as the
     * inbox draws it, with the block and character its words start at.
     *
     * @return list<array<string, mixed>>
     */
    public static function itemNotes(WorkItem $item): array
    {
        return CommentsInbox::fromOthers(Comment::query())
            ->where('audience', CommentAudience::Review)
            ->whereNull('parent_id')
            ->where('work_item_id', $item->id)
            ->where('status', CommentStatus::Open)
            ->oldest()
            ->oldest('id')
            ->get()
            ->map(fn (Comment $note): array => [
                ...self::note($note),
                'block' => $note->anchor['block_id'] ?? null,
                'start' => (int) ($note->anchor['start'] ?? 0),
            ])
            ->values()
            ->all();
    }

    /**
     * Top-level reviewer notes from anyone but the writer, narrowed to a work, a reviewer by exact name, and a search.
     *
     * @return Builder<Comment>
     */
    private static function reviewNotes(?string $slug, ?string $who, ?string $search): Builder
    {
        return CommentsInbox::fromOthers(Comment::query()
            ->where('audience', CommentAudience::Review)
            ->whereNull('parent_id')
            ->whereNotNull('user_id'))
            ->when($slug !== null, fn (Builder $query): Builder => $query->whereHas('work', fn (Builder $work) => $work->where('slug', $slug)))
            ->when($who !== null, fn (Builder $query): Builder => $query->whereHas('user', fn (Builder $user) => $user->where('name', $who)))
            ->when($search !== null, fn (Builder $query): Builder => CommentsInbox::matching($query, (string) $search));
    }

    /**
     * Each reviewer place: its notes in the order of the text, the place's title and address.
     *
     * @param  Collection<int, Comment>  $notes
     * @param  Collection<int|string, Collection<int, WorkItem>>  $itemsByWork
     * @param  Collection<int|string, array<string, mixed>>  $bodies
     * @return list<array<string, mixed>>
     */
    private static function noteGroups(Collection $notes, Collection $itemsByWork, Collection $bodies): array
    {
        $groups = $notes
            ->groupBy(fn (Comment $note): string => $note->work_item_id !== null ? (string) $note->work_item_id : 'w'.$note->work_id)
            ->map(function (Collection $group) use ($itemsByWork, $bodies): array {
                /** @var Comment $first */
                $first = $group->first();
                $work = $first->work;
                $items = $itemsByWork->get($work->id, collect());
                $item = $first->work_item_id === null ? null : $items->firstWhere('id', $first->work_item_id);
                $doc = $first->work_item_id === null ? null : $bodies->get($first->work_item_id);

                return [
                    'key' => $first->work_item_id !== null ? (string) $first->work_item_id : 'w'.$work->id,
                    'item' => $item?->id,
                    'work' => ['slug' => $work->slug, 'title' => $work->title, 'cover' => WorkPresenter::cover($work)],
                    'title' => CommentPlaces::placeTitle($work, $item, $items),
                    'sub' => CommentPlaces::placeSub($work, $item, $items),
                    'new' => $group->filter(fn (Comment $note): bool => $note->seen_at === null)->count(),
                    'open' => self::writeUrl($work, $item, $items),
                    'notes' => self::inDocumentOrder($group, $doc)
                        ->map(fn (Comment $note): array => self::noteShape($note, $doc, $work))
                        ->values()
                        ->all(),
                    'newest' => max(array_map(fn (Comment $note): int => $note->created_at->getTimestamp(), $group->all())),
                ];
            })
            ->values()
            ->all();

        usort($groups, fn (array $a, array $b): int => $b['newest'] <=> $a['newest']);

        return array_map(function (array $group): array {
            unset($group['newest']);

            return $group;
        }, $groups);
    }

    /**
     * Line and edit marks in the order they sit in the text, then the comments on the whole piece, newest first.
     *
     * @param  Collection<int, Comment>  $group
     * @param  array<string, mixed>|null  $doc
     * @return Collection<int, Comment>
     */
    private static function inDocumentOrder(Collection $group, ?array $doc): Collection
    {
        $notes = $group->all();

        usort($notes, function (Comment $a, Comment $b) use ($doc): int {
            $rankA = self::rank($a);
            $rankB = self::rank($b);

            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }

            if ($rankA === 0) {
                return [self::blockIndex($doc, $a->anchor['block_id'] ?? null), (int) ($a->anchor['start'] ?? 0)]
                    <=> [self::blockIndex($doc, $b->anchor['block_id'] ?? null), (int) ($b->anchor['start'] ?? 0)];
            }

            return [$b->created_at->getTimestamp(), $b->id] <=> [$a->created_at->getTimestamp(), $a->id];
        });

        return collect($notes);
    }

    private static function rank(Comment $note): int
    {
        return match ($note->kind) {
            CommentKind::Line, CommentKind::Edit => 0,
            CommentKind::Comment => 1,
            default => 2,
        };
    }

    /**
     * @param  array<string, mixed>|null  $doc
     */
    private static function blockIndex(?array $doc, mixed $blockId): int
    {
        if ($blockId === null) {
            return PHP_INT_MAX;
        }

        foreach ($doc['content'] ?? [] as $index => $block) {
            if ((string) ($block['attrs']['id'] ?? '') === (string) $blockId) {
                return $index;
            }
        }

        return PHP_INT_MAX;
    }

    /**
     * @return array<string, mixed>
     */
    private static function noteShape(Comment $note, ?array $doc, Work $work): array
    {
        $context = CommentQuote::context($note, $doc);
        $isEdit = $note->kind === CommentKind::Edit;

        return [
            'id' => $note->id,
            'who' => $note->user?->name ?: 'Someone',
            'seed' => $note->user?->avatar_seed ?: ($note->user?->name ?: 'reviewer'),
            'at' => ReaderPage::ago($note->created_at),
            'kind' => $note->kind->value,
            'scope' => match ($note->kind) {
                CommentKind::Comment => 'On the whole '.CommentPlaces::unitWord($work),
                CommentKind::Book => 'On the whole work',
                default => null,
            },
            'pre' => $context['pre'],
            'quote' => $context['quote'],
            'post' => $context['post'],
            'del' => $isEdit ? (string) ($note->suggestion['deleted'] ?? '') : '',
            'ins' => $isEdit ? (string) ($note->suggestion['inserted'] ?? '') : '',
            'text' => (string) $note->body,
            'status' => $note->status->value,
            'new' => $note->seen_at === null,
            'replies' => $note->replies->map(fn (Comment $reply): array => CommentReaders::reply($reply))->values()->all(),
        ];
    }

    /**
     * The address a reviewer note's place opens at in the writing screen; a book note opens at its first chapter or piece.
     */
    private static function writeUrl(Work $work, ?WorkItem $item, Collection $items): string
    {
        if ($item !== null) {
            return '/works/'.$work->slug.'/write/'.$item->id;
        }

        $first = $items->first(fn (WorkItem $candidate): bool => in_array($candidate->type, [WorkItemType::Chapter, WorkItemType::Piece], true));

        return $first === null ? WorksAdmin::writeHref($work, null) : '/works/'.$work->slug.'/write/'.$first->id;
    }
}
