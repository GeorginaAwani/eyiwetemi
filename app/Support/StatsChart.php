<?php

namespace App\Support;

use App\Models\Work;
use App\Models\WorkItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The chart the stats page draws for a range: one bucket per day, or per month for the 12-month and all-time ranges, each
 * with its label and tooltip, and what went up on each day of a daily chart.
 *
 * @phpstan-type Span array{from: Carbon, to: Carbon, previous: array{from: Carbon, to: Carbon}|null, monthly: bool, keys: list<string>}
 */
class StatsChart
{
    /**
     * The chart's buckets: a day with what went up that day, or a month (with its year) for the 12-month and all-time ranges.
     *
     * @param  Span  $span
     * @param  array<string, string>  $events
     * @return list<array{lab: string, tip: string, ev: string|null, y?: int}>
     */
    public static function buckets(array $span, Carbon $today, array $events): array
    {
        $currentMonth = $today->format('Y-m');

        return array_map(function (string $key) use ($span, $currentMonth, $events): array {
            if ($span['monthly']) {
                $month = Carbon::createFromFormat('Y-m-d', $key.'-01', Reading::timezone())->startOfDay();
                $tip = $month->format('F Y').($key === $currentMonth ? ', so far' : '');

                return ['lab' => $month->format('M'), 'tip' => $tip, 'ev' => null, 'y' => (int) $month->format('Y')];
            }

            $day = Carbon::createFromFormat('Y-m-d', $key, Reading::timezone())->startOfDay();

            return ['lab' => $day->format('j M'), 'tip' => $day->format('D j M'), 'ev' => $events[$key] ?? null];
        }, $span['keys']);
    }

    /**
     * What went up on each day of a day-by-day chart: a chapter or piece that came out, or a work's first release.
     * Two at most, joined with a middle dot. Monthly charts carry no such line.
     *
     * @param  Collection<int, Work>  $works
     * @param  Span  $span
     * @return array<string, string>
     */
    public static function eventsByDay(Collection $works, array $span): array
    {
        if ($span['monthly']) {
            return [];
        }

        $wanted = array_flip($span['keys']);
        $lines = [];

        foreach ($works as $work) {
            $dated = $work->items->filter(fn (WorkItem $item): bool => $item->published_at !== null)->values();

            if ($dated->isEmpty()) {
                continue;
            }

            $multi = StatsWorks::publishedItems($work)->count() > 1;
            $first = $dated->sortBy(fn (WorkItem $item): int => $item->published_at->getTimestamp())->first();
            $numbers = StatsWorks::numbersOf($work);

            foreach ($dated as $item) {
                $day = $item->published_at->copy()->setTimezone(Reading::timezone())->toDateString();

                if (! isset($wanted[$day])) {
                    continue;
                }

                $lines[$day][] = [
                    'at' => $item->published_at->getTimestamp(),
                    'id' => $item->id,
                    'text' => $multi && $item->id !== $first->id
                        ? $work->title.', '.WorkPresenter::unit($work).' '.$numbers[$item->id].' went up'
                        : $work->title.' went up',
                ];
            }
        }

        $events = [];

        foreach ($lines as $day => $items) {
            usort($items, fn (array $a, array $b): int => [$a['at'], $a['id']] <=> [$b['at'], $b['id']]);
            $events[$day] = implode(' · ', array_column(array_slice($items, 0, 2), 'text'));
        }

        return $events;
    }
}
