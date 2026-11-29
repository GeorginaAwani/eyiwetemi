<?php

namespace App\Support;

use App\Enums\SitePageKey;
use App\Models\LinkCheck;
use App\Models\Notice;
use App\Models\SitePage;
use App\Models\SiteSetting;
use App\Models\Work;
use Illuminate\Support\Carbon;

/**
 * What on the site needs a look: In print store links that did not open, the notice up now, and the Home pin while its
 * date is still ahead.
 */
class DeskSite
{
    /**
     * What needs a look on the site: store links that did not open, a notice up now, and a Home pin with a date.
     *
     * @return list<array{kind: string, before: string, bold: string|null, after: string, href: string, action: string}>
     */
    public static function site(): array
    {
        return [...self::brokenLinks(), ...self::liveNotice(), ...self::homePin()];
    }

    /**
     * Store links in the published In print page whose last check failed.
     *
     * @return list<array{kind: string, before: string, bold: string|null, after: string, href: string, action: string}>
     */
    private static function brokenLinks(): array
    {
        $stores = [];

        foreach (self::publishedBooks() as $book) {
            foreach ($book['formats'] ?? [] as $format) {
                foreach ($format['stores'] ?? [] as $store) {
                    if (! empty($store['url'])) {
                        $stores[] = ['book' => $book, 'store' => $store, 'hash' => hash('sha256', (string) $store['url'])];
                    }
                }
            }
        }

        $broken = LinkCheck::query()
            ->whereIn('url_hash', array_column($stores, 'hash'))
            ->where('ok', false)
            ->pluck('url_hash')
            ->all();

        return collect($stores)
            ->filter(fn (array $row): bool => in_array($row['hash'], $broken, true))
            ->map(fn (array $row): array => [
                'kind' => 'broken',
                'before' => 'The '.($row['store']['store'] ?? '').' link for ',
                'bold' => (string) ($row['book']['title'] ?? ''),
                'after' => ' didn’t open',
                'href' => '/site?tab=print&open='.rawurlencode((string) ($row['book']['slug'] ?? '')),
                'action' => 'Fix it',
            ])
            ->values()
            ->all();
    }

    /**
     * The notice that is up now, if one is.
     *
     * @return list<array{kind: string, before: string, bold: string|null, after: string, href: string, action: string}>
     */
    private static function liveNotice(): array
    {
        $notice = Notice::query()->live()->latest('starts_at')->first();

        if ($notice === null) {
            return [];
        }

        return [[
            'kind' => 'notice',
            'before' => $notice->ends_at !== null ? 'Notice up until '.DeskTime::stamp($notice->ends_at, true) : 'Notice up',
            'bold' => null,
            'after' => '',
            'href' => '/site?tab=notice',
            'action' => 'Edit',
        ]];
    }

    /**
     * The Home pin, while its date is still ahead and its work is listed.
     *
     * @return list<array{kind: string, before: string, bold: string|null, after: string, href: string, action: string}>
     */
    private static function homePin(): array
    {
        $pin = SiteSetting::get('home_pin');

        if (! is_array($pin) || ! isset($pin['slug'], $pin['until'])) {
            return [];
        }

        $until = Carbon::parse($pin['until']);
        $work = $until->isFuture()
            ? Work::query()->listed()->where('slug', $pin['slug'])->first(['id', 'title', 'slug'])
            : null;

        if ($work === null) {
            return [];
        }

        return [[
            'kind' => 'pin',
            'before' => '',
            'bold' => $work->title,
            'after' => ' leads Home until '.DeskTime::dayStamp($until),
            'href' => '/site?tab=home',
            'action' => 'Change',
        ]];
    }

    /**
     * The published In print books, from the live page.
     *
     * @return list<array<string, mixed>>
     */
    private static function publishedBooks(): array
    {
        $live = SitePage::query()->firstWhere('key', SitePageKey::InPrint)?->live;

        return is_array($live) ? array_values($live['books'] ?? []) : [];
    }
}
