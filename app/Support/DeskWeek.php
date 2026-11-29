<?php

namespace App\Support;

use App\Enums\StatSubject;
use App\Models\DailyStat;
use App\Models\Subscriber;
use App\Models\Work;
use App\Models\WritingDay;
use Carbon\CarbonInterface;

/**
 * The week on the desk: the reads and words of the last seven days against the seven before them, the reads by day, the
 * most-read work, and the subscriber counts. Every time is West Africa Time.
 *
 * @phpstan-type Cover array{src: string|null, color: string, dark: bool}
 */
class DeskWeek
{
    /**
     * The week so far (the last seven days, today last) against the seven days before it, with the top work and the
     * subscriber counts. Reads are the site's daily total, which is the sum of every work's reads.
     *
     * @return array{reads: int, before: int, spark: list<int>, top: array{href: string, title: string, cover: Cover, reads: int}|null, words: int, subscribers: int, newSubscribers: int}
     */
    public static function week(): array
    {
        $today = now(Reading::timezone())->startOfDay();
        $weekStart = $today->copy()->subDays(6);
        $previousStart = $weekStart->copy()->subDays(7);

        $dailyReads = DailyStat::query()
            ->where('subject', StatSubject::Site)
            ->whereBetween('day', [$previousStart->toDateString(), $today->toDateString()])
            ->get()
            ->mapWithKeys(fn (DailyStat $stat): array => [$stat->day->toDateString() => (int) $stat->reads]);

        $spark = array_map(fn (string $day): int => $dailyReads->get($day, 0), self::days($weekStart, 7));

        return [
            'reads' => array_sum($spark),
            'before' => array_sum(array_map(fn (string $day): int => $dailyReads->get($day, 0), self::days($previousStart, 7))),
            'spark' => $spark,
            'top' => self::topWork($weekStart, $today),
            'words' => (int) WritingDay::query()
                ->whereBetween('day', [$weekStart->toDateString(), $today->toDateString()])
                ->sum('words_added'),
            'subscribers' => Subscriber::query()->confirmed()->count(),
            'newSubscribers' => Subscriber::query()->confirmed()->where('confirmed_at', '>=', $weekStart->utc())->count(),
        ];
    }

    /**
     * The most-read work this week, or null when none was read.
     *
     * @return array{href: string, title: string, cover: Cover, reads: int}|null
     */
    private static function topWork(CarbonInterface $from, CarbonInterface $to): ?array
    {
        $row = DailyStat::query()
            ->where('subject', StatSubject::Work)
            ->whereBetween('day', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('subject_id, sum(reads) as total_reads')
            ->groupBy('subject_id')
            ->havingRaw('sum(reads) > 0')
            ->orderByDesc('total_reads')
            ->orderBy('subject_id')
            ->first();

        $work = $row === null ? null : Work::query()->with('cover')->find((int) $row->subject_id);

        if ($work === null) {
            return null;
        }

        return [
            'href' => '/stats?r=7&open='.$work->slug,
            'title' => $work->title,
            'cover' => WorkPresenter::cover($work),
            'reads' => (int) $row->total_reads,
        ];
    }

    /**
     * The seven-day span starting at a day, as dates.
     *
     * @return list<string>
     */
    private static function days(CarbonInterface $from, int $count): array
    {
        return array_map(
            fn (int $offset): string => $from->copy()->addDays($offset)->toDateString(),
            range(0, $count - 1),
        );
    }
}
