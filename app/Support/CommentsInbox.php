<?php

namespace App\Support;

use App\Enums\CommentAudience;
use App\Enums\UserRole;
use App\Models\Comment;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Work;
use Illuminate\Database\Eloquent\Builder;

/**
 * The comments inbox: readers' comments grouped by chapter or piece, reviewers' notes grouped the same way (open and
 * done apart), the tab counts, the works each tab lists, and the mail switches. Shapes are what the Comments page draws.
 *
 * @phpstan-type Cover array{src: string|null, color: string, dark: bool}
 */
class CommentsInbox
{
    /**
     * New readers' comments (a thread counts once, however many replies are new) and new open reviewer notes.
     *
     * @return array{r: int, v: int}
     */
    public static function counts(): array
    {
        return [
            'r' => DeskComments::newReaderThreads()->count(),
            'v' => DeskComments::reviewerMarks()->whereNull('seen_at')->count(),
        ];
    }

    /**
     * The works each tab lists, with what is new in each. Most new first, then by title.
     *
     * @return array{r: list<array{slug: string, title: string, new: int}>, v: list<array{slug: string, title: string, new: int}>}
     */
    public static function works(): array
    {
        $readers = self::fromOthers(Comment::query()
            ->where('audience', CommentAudience::Public)
            ->whereNull('parent_id')
            ->whereNotNull('work_item_id'));

        return [
            'r' => self::workOptions($readers, DeskComments::newReaderThreads()),
            'v' => self::workOptions(DeskComments::reviewerMarks(), DeskComments::reviewerMarks()->whereNull('seen_at')),
        ];
    }

    /**
     * Whether mail goes out each day about readers' comments, and at once about reviewers' notes.
     *
     * @return array{r: bool, v: bool}
     */
    public static function mail(): array
    {
        return [
            'r' => (bool) SiteSetting::get('mail.readers_daily', true),
            'v' => (bool) SiteSetting::get('mail.reviewers_now', true),
        ];
    }

    /**
     * The writer's name and photo, as the inbox shows her.
     *
     * @return array{name: string, photo: string|null}
     */
    public static function me(User $author): array
    {
        return ['name' => $author->name, 'photo' => ReaderPage::authorPhoto()];
    }

    /**
     * Marks comments and notes seen. Only those written by readers or reviewers count; the writer's own are left alone.
     *
     * @param  list<int>  $ids
     */
    public static function markSeen(array $ids): void
    {
        self::fromOthers(Comment::query())
            ->where(fn (Builder $query) => $query->whereIn('id', $ids)->orWhereIn('parent_id', $ids))
            ->whereNull('seen_at')
            ->update(['seen_at' => now()]);
    }

    /**
     * Works for one tab: those with a member, with how many of their members are unseen.
     *
     * @param  Builder<Comment>  $members
     * @param  Builder<Comment>  $unseen
     * @return list<array{slug: string, title: string, new: int}>
     */
    private static function workOptions(Builder $members, Builder $unseen): array
    {
        $new = (clone $unseen)->selectRaw('work_id, count(*) as total')->groupBy('work_id')->pluck('total', 'work_id');

        return Work::query()
            ->whereIn('id', (clone $members)->select('work_id'))
            ->get(['id', 'slug', 'title', 'untitled_number'])
            ->map(fn (Work $work): array => ['slug' => $work->slug, 'title' => $work->title, 'new' => (int) ($new[$work->id] ?? 0)])
            ->sort(fn (array $a, array $b): int => [-$a['new'], mb_strtolower($a['title'])] <=> [-$b['new'], mb_strtolower($b['title'])])
            ->values()
            ->all();
    }

    /**
     * Keeps the comments whose text, quote, writer, replies, work or chapter title has the search in it, ignoring case.
     *
     * @param  Builder<Comment>  $query
     * @return Builder<Comment>
     */
    public static function matching(Builder $query, string $search): Builder
    {
        $like = '%'.addcslashes($search, '%_\\').'%';

        return $query->where(fn (Builder $match) => $match
            ->where('body', 'ilike', $like)
            ->orWhereRaw("anchor->>'quote' ilike ?", [$like])
            ->orWhereHas('user', fn (Builder $user) => $user->where('username', 'ilike', $like)->orWhere('name', 'ilike', $like))
            ->orWhereHas('replies', fn (Builder $reply) => $reply->where('body', 'ilike', $like))
            ->orWhereHas('work', fn (Builder $work) => $work->where('title', 'ilike', $like))
            ->orWhereHas('workItem', fn (Builder $item) => $item->where('title', 'ilike', $like)));
    }

    /**
     * Narrows a comments query to what anyone but the writer wrote (or what no account wrote any more).
     *
     * @param  Builder<Comment>  $query
     * @return Builder<Comment>
     */
    public static function fromOthers(Builder $query): Builder
    {
        return $query->where(fn (Builder $others) => $others
            ->whereNull('user_id')
            ->orWhereNotIn('user_id', User::query()->select('id')->where('role', UserRole::Author)));
    }
}
