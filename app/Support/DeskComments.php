<?php

namespace App\Support;

use App\Enums\CommentAudience;
use App\Enums\CommentKind;
use App\Enums\CommentStatus;
use App\Enums\UserRole;
use App\Models\Comment;
use App\Models\User;
use App\Models\Work;
use App\Models\WorkItem;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;

/**
 * The comments side of the desk: readers' comments on the site and reviewers' open marks on the drafts, what counts as
 * new in each, and the lines the desk shows for them.
 */
class DeskComments
{
    /**
     * Reader comments on the site: how many are unseen, and the three newest of those.
     *
     * @return array{count: int, rows: list<array{href: string, who: string, on: string, ago: string, text: string}>}
     */
    public static function comments(): array
    {
        $readers = self::readerComments();

        $newest = (clone $readers)
            ->whereNull('seen_at')
            ->with([
                'user' => fn (Relation $query) => $query->select(['id', 'username']),
                'work' => fn (Relation $query) => $query->select(DeskItems::WORK_COLUMNS),
                'workItem' => fn (Relation $query) => $query->select(DeskItems::ITEM_COLUMNS),
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        $items = DeskItems::itemsByWork($newest->pluck('work_id')->all());

        return [
            'count' => self::newReaderThreads()->count(),
            'rows' => $newest->map(function (Comment $comment) use ($items): array {
                $work = $comment->work;

                return [
                    'href' => '/comments?w='.$work->slug,
                    'who' => $comment->user?->username ?? 'Someone',
                    'on' => self::onLabel($work, $comment->workItem, $items->get($work->id, collect())),
                    'ago' => self::commentAgo($comment->created_at),
                    'text' => (string) $comment->body,
                ];
            })->values()->all(),
        ];
    }

    /**
     * Reviewers' open marks on the drafts: how many are unseen, and the two reviewers who left the newest ones.
     *
     * @return array{count: int, rows: list<array{href: string, who: string, ago: string, text: string}>}
     */
    public static function reviewers(): array
    {
        $marks = self::reviewerMarks()
            ->with([
                'user' => fn (Relation $query) => $query->select(['id', 'name']),
                'work' => fn (Relation $query) => $query->select(DeskItems::WORK_COLUMNS),
                'workItem' => fn (Relation $query) => $query->select(DeskItems::ITEM_COLUMNS),
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $items = DeskItems::itemsByWork($marks->pluck('work_id')->unique()->all());

        $rows = $marks->groupBy('user_id')->take(2)->map(function (Collection $group) use ($items): array {
            /** @var Comment $newest */
            $newest = $group->first();
            $work = $newest->work;
            $reviewer = $newest->user;

            $place = $group->filter(fn (Comment $mark): bool => (int) $mark->work_id === (int) $newest->work_id
                && (int) $mark->work_item_id === (int) $newest->work_item_id);
            $notes = $place->filter(fn (Comment $mark): bool => $mark->kind !== CommentKind::Edit)->count();
            $edits = $place->count() - $notes;

            $phrases = [];

            if ($notes > 0) {
                $phrases[] = $notes === 1 ? '1 note' : $notes.' notes';
            }

            if ($edits > 0) {
                $phrases[] = $edits === 1 ? '1 edit' : $edits.' edits';
            }

            return [
                'href' => '/comments?tab=rev&who='.rawurlencode($reviewer->name),
                'who' => $reviewer->name,
                'ago' => self::commentAgo($newest->created_at),
                'text' => 'Left '.implode(' and ', $phrases).' on '.self::placeLabel($work, $newest->workItem, $items->get($work->id, collect())),
            ];
        })->values()->all();

        return [
            'count' => self::reviewerMarks()->whereNull('seen_at')->count(),
            'rows' => $rows,
        ];
    }

    /**
     * Reviewers' open top-level notes and marks on the drafts, from anyone but the writer.
     *
     * @return Builder<Comment>
     */
    public static function reviewerMarks(): Builder
    {
        return Comment::query()
            ->where('audience', CommentAudience::Review)
            ->where('status', CommentStatus::Open)
            ->whereNull('parent_id')
            ->whereNotNull('user_id')
            ->whereNotIn('user_id', self::authorsQuery());
    }

    /**
     * Readers' comments that count as new: top-level comments not yet seen, or with a reader's reply not yet seen.
     * Seeing a comment sees its replies too, so a thread is new once, however many replies come in.
     *
     * @return Builder<Comment>
     */
    public static function newReaderThreads(): Builder
    {
        return self::readerComments()
            ->whereNull('parent_id')
            ->where(fn (Builder $query) => $query->whereNull('seen_at')
                ->orWhereHas('replies', fn (Builder $reply) => $reply->whereNull('seen_at')->whereNull('hidden_at')
                    ->where(fn (Builder $who) => $who->whereNull('user_id')->orWhereNotIn('user_id', self::authorsQuery()))));
    }

    /**
     * Public comments that are not hidden and not the writer's own.
     *
     * @return Builder<Comment>
     */
    public static function readerComments(): Builder
    {
        return Comment::query()
            ->where('audience', CommentAudience::Public)
            ->whereNull('hidden_at')
            ->where(fn (Builder $query) => $query->whereNull('user_id')->orWhereNotIn('user_id', self::authorsQuery()));
    }

    /**
     * The writer's account ids, as a subquery.
     *
     * @return Builder<User>
     */
    private static function authorsQuery(): Builder
    {
        return User::query()->select('id')->where('role', UserRole::Author);
    }

    /**
     * The label for a comment's place: "The Ember Gate · Chapter 7", or the title alone when there is one chapter or piece.
     *
     * @param  Collection<int, WorkItem>  $items
     */
    private static function onLabel(Work $work, ?WorkItem $item, Collection $items): string
    {
        $unit = $item !== null && DeskItems::hasSeveralNumbered($items) ? DeskItems::unitNumber($work, $item, $items) : null;

        return $unit === null ? $work->title : $work->title.' · '.ucfirst($unit);
    }

    /**
     * The place a reviewer's marks sit: "The Ember Gate, chapter 7", or the title alone when there is one chapter or piece.
     *
     * @param  Collection<int, WorkItem>  $items
     */
    private static function placeLabel(Work $work, ?WorkItem $item, Collection $items): string
    {
        $unit = $item !== null && DeskItems::hasSeveralNumbered($items) ? DeskItems::unitNumber($work, $item, $items) : null;

        return $unit === null ? $work->title : $work->title.', '.$unit;
    }

    /**
     * How long ago a comment was, as the comment list writes it: "Now", "5 min", "2 h", "Yesterday", "3 d", "2 w".
     */
    private static function commentAgo(CarbonInterface $at): string
    {
        $seconds = max(0, now()->getTimestamp() - $at->getTimestamp());

        return match (true) {
            $seconds < 60 => 'Now',
            $seconds < 3600 => intdiv($seconds, 60).' min',
            $seconds < 86400 => intdiv($seconds, 3600).' h',
            $seconds < 2 * 86400 => 'Yesterday',
            $seconds < 7 * 86400 => intdiv($seconds, 86400).' d',
            default => (int) round($seconds / (7 * 86400)).' w',
        };
    }
}
