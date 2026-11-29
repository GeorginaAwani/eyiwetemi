<?php

namespace App\Support;

use App\Enums\StatSubject;
use App\Models\DailyStat;
use App\Models\Work;
use Illuminate\Support\Carbon;

/**
 * The admin stats page's data: the site's reads, readers and finishes over the range it is on (the last 7 or 30 days,
 * the last 12 months, or all time) against the period before it, then each public work with its chapters and how far
 * readers go on, the notes and the page visits, and where readers come from. Every time is West Africa Time.
 *
 * @phpstan-type Totals array{reads: int, readers: int, finished: int}
 * @phpstan-type Series array{reads: list<int>, readers: list<int>, finished: list<int>}
 * @phpstan-type Entry array{current: Totals, previous: Totals, series: Series}
 * @phpstan-type Span array{from: Carbon, to: Carbon, previous: array{from: Carbon, to: Carbon}|null, monthly: bool, keys: list<string>}
 */
class StatsPage
{
    /** The ranges the page offers, as the query string names them. */
    public const RANGES = ['7', '30', '12', 'all'];

    private const DEFAULT_RANGE = '30';

    /**
     * The whole stats page for one range: the site's figures and chart, the works read in it, the notes, the page
     * visits, and the sources, countries and devices. An unknown range is read as the last 30 days.
     *
     * @return array{
     *     range: string,
     *     empty: bool,
     *     figures: array{reads: array{v: int, before: int|null}, readers: array{v: int, before: int|null}, finished: array{v: int, before: int|null}},
     *     chart: array{buckets: list<array{lab: string, tip: string, ev: string|null, y?: int}>, reads: list<int>, readers: list<int>, finished: list<int>},
     *     works: list<array{slug: string, title: string, kind: string, cover: array{src: string|null, color: string, dark: bool}, likes: int, follows: int, reads: int, readers: int, finished: int, before: int|null, series: Series, multi: bool, keep: list<float>|null, chapters: list<array{no: int, title: string, reads: int, fin: int}>|null}>,
     *     notes: array{reads: int, count: int},
     *     pages: array{visits: int},
     *     sources: list<array{key: string, label: string, v: int}>,
     *     countries: list<array{code: string, name: string, v: int}>,
     *     phone: int|null,
     * }
     */
    public static function props(string $range): array
    {
        $range = in_array($range, self::RANGES, true) ? $range : self::DEFAULT_RANGE;
        $today = now(Reading::timezone())->startOfDay();
        $span = StatsRange::span($range, $today);
        $previous = $span['previous'];
        $fromDay = $span['from']->toDateString();
        $toDay = $span['to']->toDateString();
        $previousFrom = $previous === null ? null : $previous['from']->toDateString();
        $previousTo = $previous === null ? null : $previous['to']->toDateString();
        $keyIndex = array_flip($span['keys']);
        $count = count($span['keys']);

        $site = StatsDaily::emptyEntry($count);
        $works = [];

        foreach (StatsDaily::dailyRows($span) as $row) {
            $day = (string) $row->day;
            $current = $day >= $fromDay && $day <= $toDay;
            $prior = $previousFrom !== null && $day >= $previousFrom && $day <= $previousTo;
            $bucket = $current ? ($keyIndex[$span['monthly'] ? substr($day, 0, 7) : $day] ?? null) : null;

            if ((string) $row->subject === StatSubject::Site->value) {
                StatsDaily::record($site, $row, $current, $prior, $bucket);

                continue;
            }

            $workId = (int) $row->subject_id;
            $works[$workId] ??= StatsDaily::emptyEntry($count);
            StatsDaily::record($works[$workId], $row, $current, $prior, $bucket);
        }

        $publicWorks = StatsWorks::publicWorks();
        $totals = StatsDaily::rangeTotals($span);
        $follows = StatsWorks::followCounts($publicWorks);
        $events = StatsChart::eventsByDay($publicWorks, $span);

        $workRows = $publicWorks
            ->filter(fn (Work $work): bool => ($works[$work->id]['current']['reads'] ?? 0) > 0)
            ->map(fn (Work $work): array => StatsWorks::workRow($work, $works[$work->id], $previous !== null, $totals['chapters'], $follows[$work->id] ?? 0))
            ->values()
            ->all();

        usort($workRows, fn (array $a, array $b): int => $b['reads'] <=> $a['reads'] ?: strcmp($a['title'], $b['title']));

        $notes = array_values($totals['notes']);

        return [
            'range' => $range,
            'empty' => ! DailyStat::query()->where('subject', StatSubject::Work)->exists(),
            'figures' => [
                'reads' => StatsDaily::figure($site, 'reads', $previous !== null),
                'readers' => StatsDaily::figure($site, 'readers', $previous !== null),
                'finished' => StatsDaily::figure($site, 'finished', $previous !== null),
            ],
            'chart' => [
                'buckets' => StatsChart::buckets($span, $today, $events),
                'reads' => $site['series']['reads'],
                'readers' => $site['series']['readers'],
                'finished' => $site['series']['finished'],
            ],
            'works' => $workRows,
            'notes' => [
                'reads' => array_sum(array_column($notes, 'reads')),
                'count' => count(array_filter($notes, fn (array $note): bool => $note['reads'] > 0)),
            ],
            'pages' => ['visits' => $totals['pages']],
            ...StatsAudience::audience($span),
        ];
    }
}
