<?php

namespace App\Support;

use App\Enums\SitePageKey;
use App\Models\Media;
use App\Models\SitePage;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The guest site's shared pieces: the settings the header, footer and link previews read, the notice that is up,
 * and the Library's counts. They are read once and kept for a minute. A save or delete of a setting, a notice or a
 * work forgets them (AppServiceProvider wires that), so an edit shows on the next page.
 *
 * The minute is for what changes by the clock alone: a notice that starts or ends with nothing written. A notice
 * can therefore show or linger up to a minute past its time; the counts and settings only change by writes.
 *
 * The author's photo is kept the same way: it is forgotten when the About page's live copy or a picture changes.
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

    private static function readAuthorPhoto(): ?string
    {
        $id = SitePage::query()->firstWhere('key', SitePageKey::About)?->live['image'] ?? null;
        $media = $id ? Media::query()->find($id) : null;

        return $media ? WorkPresenter::mediaUrl($media->disk, $media->path) : null;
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
    }
}
