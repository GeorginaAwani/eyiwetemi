<?php

namespace App\Support;

use App\Models\Comment;
use App\Models\Note;
use App\Models\Work;
use App\Models\WorkItem;
use Illuminate\Support\Collection;

/**
 * What a page of notifications points at: its chapters, notes, replies and works, each kind loaded in one query
 * (works in one more), so a page's query count doesn't grow with its rows. A target that has gone or been hidden
 * is simply not in the lookup, which the presenter reads as gone.
 */
class NotificationTargets
{
    /** @var Collection<int, WorkItem> */
    private Collection $items;

    /** @var Collection<int, Note> */
    private Collection $notes;

    /** @var Collection<int, Comment> */
    private Collection $replies;

    /** @var Collection<int, Work> */
    private Collection $works;

    private bool $authorPhotoRead = false;

    private ?string $authorPhoto = null;

    /**
     * Loads everything the given notifications point at.
     *
     * @param  list<array<string, mixed>>  $notifications  each notification's stored data
     */
    public static function loadFor(array $notifications): self
    {
        $targets = new self;
        $itemIds = self::idsOf($notifications, 'chapter', 'work_item_id');
        $noteIds = self::idsOf($notifications, 'note', 'note_id');
        $replyIds = self::idsOf($notifications, 'reply', 'comment_id');

        $targets->items = $itemIds === []
            ? collect()
            : WorkItem::query()->released()->whereKey($itemIds)->get(['id', 'work_id', 'title', 'live_words'])->keyBy('id');
        $targets->notes = $noteIds === []
            ? collect()
            : Note::query()->released()->whereKey($noteIds)->get(['id', 'live_text', 'work_id'])->keyBy('id');
        $targets->replies = $replyIds === []
            ? collect()
            : Comment::query()->whereNull('hidden_at')->with('user:id,name,avatar_seed,role')
                ->whereKey($replyIds)->get(['id', 'user_id', 'work_id', 'work_item_id', 'body'])->keyBy('id');

        $workIds = collect([
            ...self::idsOf($notifications, 'work', 'work_id'),
            ...$targets->items->pluck('work_id'),
            ...$targets->notes->pluck('work_id'),
            ...$targets->replies->pluck('work_id'),
        ])->filter()->unique()->values()->all();
        $targets->works = $workIds === []
            ? collect()
            : WorkPresenter::query()->whereKey($workIds)->get()->keyBy('id');

        return $targets;
    }

    public function item(int $id): ?WorkItem
    {
        return $this->items->get($id);
    }

    public function note(int $id): ?Note
    {
        return $this->notes->get($id);
    }

    public function reply(int $id): ?Comment
    {
        return $this->replies->get($id);
    }

    public function work(int $id): ?Work
    {
        return $this->works->get($id);
    }

    /**
     * The site's author photo, read once however many replies come from her.
     */
    public function authorPhoto(): ?string
    {
        if (! $this->authorPhotoRead) {
            $this->authorPhoto = ReaderPage::authorPhoto();
            $this->authorPhotoRead = true;
        }

        return $this->authorPhoto;
    }

    /**
     * The distinct ids of one kind of notification, skipping ones without an id.
     *
     * @param  list<array<string, mixed>>  $notifications
     * @return list<int>
     */
    private static function idsOf(array $notifications, string $kind, string $field): array
    {
        $ids = [];
        foreach ($notifications as $data) {
            if (($data['kind'] ?? null) === $kind && (int) ($data[$field] ?? 0) > 0) {
                $ids[] = (int) $data[$field];
            }
        }

        return array_values(array_unique($ids));
    }
}
