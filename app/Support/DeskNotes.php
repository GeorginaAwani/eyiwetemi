<?php

namespace App\Support;

use App\Enums\PublishStatus;
use App\Models\Like;
use App\Models\Note;
use App\Models\SiteSetting;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * The notes on the desk: the next note going out, the note edited last, and the hearts the notes got since the desk
 * last looked. Every time is West Africa Time.
 */
class DeskNotes
{
    /**
     * The next note going out and the note edited last, with the hearts the notes got since the desk last looked.
     *
     * @return array{rows: list<array{href: string, text: string, meta: string, scheduled: bool}>, hearts: int}
     */
    public static function notes(): array
    {
        $scheduled = Note::query()
            ->where('status', PublishStatus::Scheduled)
            ->where('scheduled_at', '>', now()->utc())
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->first(['id', 'draft_text', 'scheduled_at']);

        $drafted = Note::query()
            ->where('status', PublishStatus::Draft)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first(['id', 'draft_text']);

        $rows = [];

        if ($scheduled !== null) {
            $rows[] = [
                'href' => '/notes?n='.$scheduled->id,
                'text' => (string) $scheduled->draft_text,
                'meta' => DeskTime::stamp($scheduled->scheduled_at, true),
                'scheduled' => true,
            ];
        }

        if ($drafted !== null) {
            $rows[] = [
                'href' => '/notes?n='.$drafted->id,
                'text' => (string) $drafted->draft_text,
                'meta' => 'Draft',
                'scheduled' => false,
            ];
        }

        return ['rows' => $rows, 'hearts' => self::hearts()];
    }

    /**
     * The unique readers the desk has been told about since it last looked at hearts, or the last seven days.
     */
    private static function hearts(): int
    {
        return Like::query()
            ->where('likeable_type', (new Note)->getMorphClass())
            ->where('created_at', '>', self::heartsSince())
            ->count();
    }

    /**
     * When the desk last looked at the hearts (UTC), or seven days back when it never has.
     */
    public static function heartsSince(): CarbonInterface
    {
        $seenAt = SiteSetting::get('desk.hearts_seen_at');

        return is_string($seenAt) && $seenAt !== '' ? Carbon::parse($seenAt)->utc() : now()->utc()->subDays(7);
    }
}
