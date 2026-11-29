<?php

namespace App\Support;

use App\Models\DailyStat;
use Illuminate\Support\Carbon;

/**
 * The span a stats range covers: its first and last day, the period before it (none for all time), whether its chart
 * counts months, and the bucket keys the chart draws. Every time is West Africa Time.
 *
 * @phpstan-type Span array{from: Carbon, to: Carbon, previous: array{from: Carbon, to: Carbon}|null, monthly: bool, keys: list<string>}
 */
class StatsRange
{
    /**
     * The days or months a range covers, the period before it (none for all time), and the chart's bucket keys.
     *
     * @return Span
     */
    public static function span(string $range, Carbon $today): array
    {
        $from = match ($range) {
            '7', '30' => $today->copy()->subDays((int) $range - 1),
            '12' => $today->copy()->startOfMonth()->subMonths(11),
            default => self::firstDay() ?? $today->copy(),
        };
        $monthly = $range === '12' || $range === 'all';
        $previous = null;

        if ($range !== 'all') {
            $length = (int) $from->diffInDays($today) + 1;
            $previous = ['from' => $from->copy()->subDays($length), 'to' => $from->copy()->subDay()];
        }

        return [
            'from' => $from,
            'to' => $today,
            'previous' => $previous,
            'monthly' => $monthly,
            'keys' => self::keys($from, $today, $monthly),
        ];
    }

    /**
     * One bucket key per day ("2026-11-27") or per month ("2026-11") from the range's start through today.
     *
     * @return list<string>
     */
    private static function keys(Carbon $from, Carbon $to, bool $monthly): array
    {
        $keys = [];
        $cursor = $monthly ? $from->copy()->startOfMonth() : $from->copy();
        $last = $monthly ? $to->copy()->startOfMonth() : $to->copy();

        while ($cursor->lte($last)) {
            $keys[] = $cursor->format($monthly ? 'Y-m' : 'Y-m-d');

            if ($monthly) {
                $cursor->addMonth();
            } else {
                $cursor->addDay();
            }
        }

        return $keys;
    }

    /**
     * The first day with any stats, in West Africa Time, or null when there are none.
     */
    private static function firstDay(): ?Carbon
    {
        $first = DailyStat::query()->min('day');

        return $first === null ? null : Carbon::parse((string) $first, Reading::timezone())->startOfDay();
    }
}
