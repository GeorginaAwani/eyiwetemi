<?php

namespace App\Support;

use App\Enums\StatDimension;
use App\Models\DailyBreakdown;
use Illuminate\Support\Carbon;

/**
 * Where the range's readers came from: the sources they arrived by, the countries they were in, and the share who read on
 * a phone.
 *
 * @phpstan-type Span array{from: Carbon, to: Carbon, previous: array{from: Carbon, to: Carbon}|null, monthly: bool, keys: list<string>}
 */
class StatsAudience
{
    /** The icon key of each named source. Any other source is a website's host, drawn as a link. */
    private const SOURCE_KEYS = [
        'Direct' => 'direct',
        'Instagram' => 'ig',
        'X' => 'x_',
        'Newsletter' => 'mail',
        'Google' => 'gg',
        'WhatsApp' => 'wa',
        'Facebook' => 'fb',
        'Goodreads' => 'gr',
        'TikTok' => 'tt',
    ];

    /**
     * Where the range's readers came from, the countries they were in and the share on phones.
     *
     * @param  Span  $span
     * @return array{sources: list<array{key: string, label: string, v: int}>, countries: list<array{code: string, name: string, v: int}>, phone: int|null}
     */
    public static function audience(array $span): array
    {
        $rows = DailyBreakdown::query()
            ->whereBetween('day', [$span['from']->toDateString(), $span['to']->toDateString()])
            ->groupBy('dimension', 'value')
            ->selectRaw('dimension, value, sum(reads) as reads')
            ->toBase()
            ->get();

        $sources = [];
        $countries = [];
        $phone = 0;
        $computer = 0;

        foreach ($rows as $row) {
            $value = (string) $row->value;
            $reads = (int) $row->reads;
            $dimension = (string) $row->dimension;

            if ($dimension === StatDimension::Source->value) {
                $sources[] = ['key' => self::SOURCE_KEYS[$value] ?? 'link', 'label' => $value, 'v' => $reads];
            } elseif ($dimension === StatDimension::Country->value) {
                $code = strtolower($value);
                $countries[] = ['code' => $code, 'name' => self::countryName($code), 'v' => $reads];
            } elseif ($value === 'phone') {
                $phone += $reads;
            } elseif ($value === 'computer') {
                $computer += $reads;
            }
        }

        usort($sources, fn (array $a, array $b): int => $b['v'] <=> $a['v'] ?: strcmp($a['label'], $b['label']));
        usort($countries, fn (array $a, array $b): int => $b['v'] <=> $a['v'] ?: strcmp($a['name'], $b['name']));

        return [
            'sources' => array_values($sources),
            'countries' => array_values($countries),
            'phone' => $phone + $computer > 0 ? (int) round($phone / ($phone + $computer) * 100) : null,
        ];
    }

    /**
     * The name of a country from its two-letter code, in English. The code itself when intl cannot name it.
     */
    private static function countryName(string $code): string
    {
        $name = extension_loaded('intl') ? \Locale::getDisplayRegion('-'.$code, 'en') : '';

        return $name !== '' ? $name : strtoupper($code);
    }
}
