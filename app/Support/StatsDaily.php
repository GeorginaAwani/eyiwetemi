<?php

namespace App\Support;

use App\Enums\StatSubject;
use App\Models\DailyStat;
use App\Models\Work;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The daily rows the stats page counts: each site's and work's reads, readers and finishes, day by day, for the range and the
 * period before it, and the chapter, note and page totals over the range.
 *
 * @phpstan-type Totals array{reads: int, readers: int, finished: int}
 * @phpstan-type Series array{reads: list<int>, readers: list<int>, finished: list<int>}
 * @phpstan-type Entry array{current: Totals, previous: Totals, series: Series}
 * @phpstan-type Span array{from: Carbon, to: Carbon, previous: array{from: Carbon, to: Carbon}|null, monthly: bool, keys: list<string>}
 */
class StatsDaily
{
    /**
     * The site and work rows for the range and the period before it, in one query.
     *
     * @return Collection<int, object>
     */
    public static function dailyRows(array $span): Collection
    {
        $from = $span['previous']['from'] ?? $span['from'];

        return DailyStat::query()
            ->whereIn('subject', [StatSubject::Site, StatSubject::Work])
            ->whereBetween('day', [$from->toDateString(), $span['to']->toDateString()])
            ->toBase()
            ->get(['day', 'subject', 'subject_id', 'reads', 'readers', 'finished']);
    }

    /**
     * The chapter, note and page totals over the range, keyed by chapter and note id.
     *
     * @return array{chapters: array<int, Totals>, notes: array<int, Totals>, pages: int}
     */
    public static function rangeTotals(array $span): array
    {
        $rows = DailyStat::query()
            ->whereIn('subject', [StatSubject::Chapter, StatSubject::Note, StatSubject::Page])
            ->whereBetween('day', [$span['from']->toDateString(), $span['to']->toDateString()])
            ->groupBy('subject', 'subject_id')
            ->selectRaw('subject, subject_id, sum(reads) as reads, sum(readers) as readers, sum(finished) as finished')
            ->toBase()
            ->get();

        $totals = ['chapters' => [], 'notes' => [], 'pages' => 0];

        foreach ($rows as $row) {
            $subject = (string) $row->subject;
            $entry = ['reads' => (int) $row->reads, 'readers' => (int) $row->readers, 'finished' => (int) $row->finished];

            if ($subject === StatSubject::Chapter->value) {
                $totals['chapters'][(int) $row->subject_id] = $entry;
            } elseif ($subject === StatSubject::Note->value) {
                $totals['notes'][(int) $row->subject_id] = $entry;
            } else {
                $totals['pages'] += $entry['reads'];
            }
        }

        return $totals;
    }

    /**
     * An empty entry for one site or work: the current range's totals, the period before it, and the series per bucket.
     *
     * @return Entry
     */
    public static function emptyEntry(int $count): array
    {
        return [
            'current' => ['reads' => 0, 'readers' => 0, 'finished' => 0],
            'previous' => ['reads' => 0, 'readers' => 0, 'finished' => 0],
            'series' => [
                'reads' => array_fill(0, $count, 0),
                'readers' => array_fill(0, $count, 0),
                'finished' => array_fill(0, $count, 0),
            ],
        ];
    }

    /**
     * Adds one daily row to an entry's totals, its period before and its bucket.
     *
     * @param  Entry  $entry
     */
    public static function record(array &$entry, object $row, bool $current, bool $prior, ?int $bucket): void
    {
        $values = ['reads' => (int) $row->reads, 'readers' => (int) $row->readers, 'finished' => (int) $row->finished];

        if ($current) {
            foreach ($values as $metric => $value) {
                $entry['current'][$metric] += $value;

                if ($bucket !== null) {
                    $entry['series'][$metric][$bucket] += $value;
                }
            }
        }

        if ($prior) {
            foreach ($values as $metric => $value) {
                $entry['previous'][$metric] += $value;
            }
        }
    }

    /**
     * One of the three figures: the range's total and the period before it (null for all time).
     *
     * @param  Entry  $entry
     * @return array{v: int, before: int|null}
     */
    public static function figure(array $entry, string $metric, bool $hasPrevious): array
    {
        return [
            'v' => $entry['current'][$metric],
            'before' => $hasPrevious ? $entry['previous'][$metric] : null,
        ];
    }
}
