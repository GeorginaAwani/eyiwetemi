<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * How the desk writes a time: when a draft was last saved, and a day and time for something scheduled.
 * Every time is West Africa Time.
 */
class DeskTime
{
    /**
     * When a draft was last saved, as the writing list writes it: "Just now", "25 min ago", "2 h ago", "Yesterday",
     * "Mon" within the week, then "12 Nov" (with the year when it is not this year).
     */
    public static function when(CarbonInterface $at): string
    {
        $zone = Reading::timezone();
        $seconds = max(0, now()->getTimestamp() - $at->getTimestamp());

        if ($seconds < 60) {
            return 'Just now';
        }

        if ($seconds < 3600) {
            return intdiv($seconds, 60).' min ago';
        }

        $local = $at->copy()->setTimezone($zone);
        $today = now($zone)->startOfDay();
        $days = (int) $local->copy()->startOfDay()->diffInDays($today, true);

        if ($days === 0) {
            return intdiv($seconds, 3600).' h ago';
        }

        if ($days === 1) {
            return 'Yesterday';
        }

        if ($days < 7) {
            return $local->format('D');
        }

        return $local->format($local->year === $today->year ? 'j M' : 'j M Y');
    }

    /**
     * A day and time: "Fri 28 Nov, 20:00", or "Sat 28 Nov, 9:00 am" when twelve-hour; the year follows the date when it is not this year.
     */
    public static function stamp(CarbonInterface $at, bool $twelveHour): string
    {
        return self::dayStamp($at).', '.$at->copy()->setTimezone(Reading::timezone())->format($twelveHour ? 'g:i a' : 'H:i');
    }

    /**
     * A day alone: "Fri 28 Nov", with the year when it is not this year.
     */
    public static function dayStamp(CarbonInterface $at): string
    {
        $local = $at->copy()->setTimezone(Reading::timezone());

        return $local->format($local->year === now(Reading::timezone())->year ? 'D j M' : 'D j M Y');
    }
}
