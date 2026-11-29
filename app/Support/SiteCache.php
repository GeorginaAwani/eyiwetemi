<?php

namespace App\Support;

use App\Enums\SitePageKey;
use App\Models\Media;
use App\Models\SitePage;
use App\Models\SiteSetting;
use App\Models\Work;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The guest site's shared pieces: the settings the header, footer and link previews read, the notice that is up,
 * and the Library's counts. They are read once and kept for a minute. A save or delete of a setting, a notice or a
 * work forgets them (AppServiceProvider wires that), so an edit shows on the next page.
 *
 * The minute is for what changes by the clock alone: a notice that starts or ends with nothing written. A notice
 * can therefore show or linger up to a minute past its time; the counts and settings only change by writes.
 *
 * The author's photo is kept the same way: it is forgotten when the About page's live copy or a picture changes. The
 * Library's catalogue (its works, chapters and first texts) is forgotten when a work, a series, a picture, a chapter's
 * published state or text, or the About page changes. A chapter reordered by a bulk update (no model event) forgets
 * it where the reorder happens; anything else written without an event is picked up within the minute. The rendered
 * RSS feeds are kept ten minutes under a shared revision that the same writes drop (chapters, pieces and notes, by
 * what they show).
 *
 * @phpstan-type Pieces array{settings: array<string, mixed>, notice: array<string, mixed>|null, counts: array{all: int, novel: int, story: int, poem: int, essay: int}}
 */
class SiteCache
{
    /** Seconds the pieces are kept when nothing writes to them. */
    public const TTL = 60;

    /** The cache key the pieces are kept under. */
    public const KEY = 'site.pieces';

    /** The cache key her photo for her own comments is kept under. */
    public const AUTHOR_PHOTO_KEY = 'site.author-photo';

    /** The cache key the Library's catalogue is kept under. */
    public const CATALOGUE_KEY = 'site.library-catalogue';

    /** The cache key of the revision every rendered feed is kept under; forget() drops it, so all feeds render again. */
    public const FEED_REVISION_KEY = 'site.feed-revision';

    /** Seconds a rendered feed is kept when nothing writes to what it shows. */
    public const FEED_TTL = 600;

    /**
     * The fields of a chapter or piece that the Library and the feeds show. A save that changes none of them (a draft's
     * autosave, say) leaves the kept copies as they are.
     */
    public const ITEM_FIELDS = ['work_id', 'type', 'position', 'piece_work_id', 'title', 'description', 'status', 'published_at', 'live_words', 'live_body', 'live_text'];

    /** The fields of a note the feeds show; a note's draft autosave changes none of them. */
    public const NOTE_FIELDS = ['status', 'published_at', 'live_text'];

    /** The settings the pieces hold: contact and footer, links, and the share previews. */
    public const SETTINGS = ['contact', 'footer', 'links', 'sharing'];

    /**
     * @return Pieces
     */
    public static function pieces(): array
    {
        return Cache::memo()->remember(self::KEY, self::TTL, fn (): array => [
            'settings' => SiteSetting::many(self::SETTINGS),
            'notice' => SiteChrome::liveNotice(),
            'counts' => LibraryCounts::compute(),
        ]);
    }

    /**
     * A site setting from the pieces, or the default when it is missing or null.
     */
    public static function setting(string $key, mixed $default = null): mixed
    {
        return self::pieces()['settings'][$key] ?? $default;
    }

    /**
     * Her photo for her own comments: the About page's portrait, or null when there is none.
     */
    public static function authorPhoto(): ?string
    {
        return Cache::memo()->remember(self::AUTHOR_PHOTO_KEY, self::TTL, fn (): array => ['src' => self::readAuthorPhoto()])['src'];
    }

    /**
     * The Library's catalogue: the listed works with their chapters and pieces, and the texts of the stories, poems and
     * essays. See LibraryCatalogue for what it holds and what stays out.
     *
     * @return array{works: Collection<int, Work>, bodies: array<int, array<string, mixed>|null>}
     */
    public static function catalogue(): array
    {
        return Cache::memo()->remember(self::CATALOGUE_KEY, self::TTL, fn (): array => LibraryCatalogue::compute());
    }

    private static function readAuthorPhoto(): ?string
    {
        $id = SitePage::query()->firstWhere('key', SitePageKey::About)?->live['image'] ?? null;
        $media = $id ? Media::query()->find($id) : null;

        return $media ? WorkPresenter::mediaUrl($media->disk, $media->path) : null;
    }

    /**
     * The cache key one rendered feed is kept under: its kind (or everything) and this site's address. Every feed reads
     * the same revision, so forgetting the revision (forget()) makes each feed render again under a new key.
     */
    public static function feedKey(?string $kind): string
    {
        $revision = Cache::rememberForever(self::FEED_REVISION_KEY, fn (): string => Str::random(12));

        return 'site.feed.'.$revision.'.'.($kind ?? 'all').'.'.md5(url('/'));
    }

    /**
     * Forgets the shared pieces now, and again once any surrounding transaction commits, so a read that races the
     * write can't keep the old values.
     */
    public static function forget(): void
    {
        self::flush();
        DB::connection()->afterCommit(fn () => self::flush());
    }

    private static function flush(): void
    {
        Cache::memo()->forget(self::KEY);
        Cache::memo()->forget(self::AUTHOR_PHOTO_KEY);
        Cache::memo()->forget(self::CATALOGUE_KEY);
        Cache::forget(self::FEED_REVISION_KEY);
    }
}
