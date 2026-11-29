<?php

namespace App\Support;

use App\Enums\CommentAudience;
use App\Enums\PublishStatus;
use App\Enums\UserRole;
use App\Enums\WorkItemType;
use App\Models\Comment;
use App\Models\Like;
use App\Models\User;
use App\Models\Work;
use App\Models\WorkItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The readers' tab of the comments inbox: readers' comments grouped by chapter or piece, five groups a page, with what is
 * new in each, and the replies the writer answers with. Shapes are what the Comments page draws.
 */
class CommentReaders
{
    /** Reader groups on one page of the readers list. */
    public const GROUPS_PER_PAGE = 5;

    /** Newest comments a reader group shows even when none of them is new. */
    private const LEAD = 2;

    /** What a comment's writer, and its replies and their writers, load with. */
    private const WITH_USERS = ['user:id,name,username,avatar_seed,role', 'replies.user:id,name,username,avatar_seed,role'];

    /**
     * The readers' comments grouped by chapter or piece, the places with the newest comment first, five to a page.
     * Without a search each group leads with its new comments and its two newest; with one, every match shows.
     *
     * @return array{groups: list<array<string, mixed>>, total: int, more: bool, hits: int|null}
     */
    public static function readerGroups(User $author, ?string $slug, ?string $search, int $page): array
    {
        $matching = self::readerThreads($slug, $search);

        $places = (clone $matching)
            ->selectRaw('work_item_id, max(created_at) as newest')
            ->groupBy('work_item_id')
            ->orderByRaw('max(created_at) desc')
            ->orderByRaw('work_item_id desc')
            ->get()
            ->pluck('work_item_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->values();

        $total = $places->count();
        $pageIds = $places->forPage($page, self::GROUPS_PER_PAGE)->values();
        $hits = $search === null ? null : (clone $matching)->count();
        $more = $total > $page * self::GROUPS_PER_PAGE;

        if ($pageIds->isEmpty()) {
            return ['groups' => [], 'total' => $total, 'more' => $more, 'hits' => $hits];
        }

        $all = (clone $matching)
            ->whereIn('work_item_id', $pageIds->all())
            ->with(self::WITH_USERS)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $liked = self::likedIds($author, $all->pluck('id'));
        $comments = $all->groupBy('work_item_id');
        $newCounts = DeskComments::newReaderThreads()
            ->whereIn('work_item_id', $pageIds->all())
            ->selectRaw('work_item_id, count(*) as total')
            ->groupBy('work_item_id')
            ->pluck('total', 'work_item_id');

        $workIds = $all->pluck('work_id')->unique()->values()->all();
        $works = Work::query()->with(['cover', 'series'])->whereIn('id', $workIds)->get()->keyBy('id');
        $itemsByWork = CommentPlaces::itemsByWork($workIds);
        $groups = [];

        foreach ($pageIds as $itemId) {
            $top = $comments->get($itemId, collect())->values();

            if ($top->isEmpty()) {
                continue;
            }

            $workId = (int) $top->first()->work_id;
            $items = $itemsByWork->get($workId, collect());
            $item = $items->firstWhere('id', $itemId);
            $work = $works->get($workId);

            if ($item === null || $work === null) {
                continue;
            }

            $lead = $search === null
                ? $top->filter(fn (Comment $comment, int $index): bool => $index < self::LEAD || self::isNew($comment))->values()
                : $top;

            $groups[] = [
                'key' => (string) $itemId,
                'item' => $itemId,
                'work' => ['slug' => $work->slug, 'title' => $work->title, 'cover' => WorkPresenter::cover($work)],
                'title' => CommentPlaces::placeTitle($work, $item, $items),
                'sub' => CommentPlaces::placeSub($work, $item, $items),
                'new' => (int) ($newCounts[$itemId] ?? 0),
                'open' => self::readerUrl($work, $item, $items),
                'comments' => $lead->map(fn (Comment $comment): array => self::comment($comment, $liked))->values()->all(),
                'earlier' => $top->count() - $lead->count(),
            ];
        }

        return ['groups' => $groups, 'total' => $total, 'more' => $more, 'hits' => $hits];
    }

    /**
     * Every top-level reader comment on one chapter or piece, newest first, narrowed by a search.
     *
     * @return array{comments: list<array<string, mixed>>}
     */
    public static function itemComments(User $author, int $itemId, ?string $search): array
    {
        $comments = self::readerThreads(null, $search)
            ->where('work_item_id', $itemId)
            ->with(self::WITH_USERS)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $liked = self::likedIds($author, $comments->pluck('id'));

        return ['comments' => $comments->map(fn (Comment $comment): array => self::comment($comment, $liked))->values()->all()];
    }

    /**
     * One reader comment as the inbox draws it: its writer, when, the likes, and its replies oldest first.
     *
     * @param  array<int, true>  $liked  the comment ids the writer has liked
     * @return array<string, mixed>
     */
    private static function comment(Comment $comment, array $liked): array
    {
        return [
            'id' => $comment->id,
            'who' => self::who($comment->user),
            'seed' => self::seed($comment->user),
            'at' => ReaderPage::ago($comment->created_at),
            'text' => (string) $comment->body,
            'likes' => (int) $comment->likes_count,
            'liked' => isset($liked[$comment->id]),
            'hidden' => $comment->hidden_at !== null,
            'new' => self::isNew($comment),
            'replies' => $comment->replies->map(fn (Comment $reply): array => self::reply($reply))->values()->all(),
        ];
    }

    /**
     * One reply as the inbox draws it.
     *
     * @return array{id: int, who: string, seed: string, me: bool, at: string, text: string}
     */
    public static function reply(Comment $reply): array
    {
        return [
            'id' => $reply->id,
            'who' => self::who($reply->user),
            'seed' => self::seed($reply->user),
            'me' => $reply->user?->isAuthor() ?? false,
            'at' => ReaderPage::ago($reply->created_at),
            'text' => (string) $reply->body,
        ];
    }

    /**
     * Top-level public comments from anyone but the writer, hidden ones included, narrowed to a work and a search.
     *
     * @return Builder<Comment>
     */
    private static function readerThreads(?string $slug, ?string $search): Builder
    {
        return CommentsInbox::fromOthers(Comment::query()
            ->where('audience', CommentAudience::Public)
            ->whereNull('parent_id')
            ->whereNotNull('work_item_id'))
            ->when($slug !== null, fn (Builder $query): Builder => $query->whereHas('work', fn (Builder $work) => $work->where('slug', $slug)))
            ->when($search !== null, fn (Builder $query): Builder => CommentsInbox::matching($query, (string) $search));
    }

    private static function isNew(Comment $comment): bool
    {
        if ($comment->hidden_at !== null) {
            return false;
        }

        return $comment->seen_at === null || $comment->replies->contains(
            fn (Comment $reply): bool => $reply->seen_at === null && $reply->hidden_at === null && $reply->user?->role !== UserRole::Author,
        );
    }

    /**
     * The people who liked a set of comments, as the writer's likes.
     *
     * @return array<int, true>
     */
    private static function likedIds(User $author, Collection $commentIds): array
    {
        return Like::query()
            ->where('user_id', $author->id)
            ->where('likeable_type', (new Comment)->getMorphClass())
            ->whereIn('likeable_id', $commentIds->all())
            ->pluck('likeable_id')
            ->mapWithKeys(fn (mixed $id): array => [(int) $id => true])
            ->all();
    }

    private static function who(?User $user): string
    {
        return $user?->username ?: ($user?->name ?: 'Someone');
    }

    private static function seed(?User $user): string
    {
        return $user?->avatar_seed ?: ($user?->username ?: 'reader');
    }

    /**
     * The public address a reader comment's place opens at: the chapter's number as readers see it, or the work's page.
     */
    private static function readerUrl(Work $work, ?WorkItem $item, Collection $items): string
    {
        $base = rtrim((string) config('app.url'), '/').'/library/'.$work->slug;

        if ($item === null || $work->kind->isSingle()) {
            return $base.'#comments';
        }

        return $base.'/'.self::readerNumber($item, $items).'#comments';
    }

    /**
     * The chapter's number among the released chapters and pieces, which is the number its reading page has.
     */
    private static function readerNumber(WorkItem $item, Collection $items): int
    {
        $released = $items
            ->filter(fn (WorkItem $sibling): bool => in_array($sibling->type, [WorkItemType::Chapter, WorkItemType::Piece], true)
                && in_array($sibling->status, [PublishStatus::Published, PublishStatus::Unpublished], true))
            ->values();

        $index = $released->search(fn (WorkItem $sibling): bool => (int) $sibling->id === (int) $item->id);

        return $index === false ? 1 : $index + 1;
    }
}
