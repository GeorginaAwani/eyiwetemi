<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SiteNoticeRequest;
use App\Models\Notice;
use App\Support\NoticeAdmin;
use App\Support\SitePages;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * The one notice up or scheduled: written, started now or on a day, given an end, edited while it is up, and taken down (an
 * up notice goes to the earlier list; a scheduled one is cancelled). Each answer carries the notice tab's props.
 */
class SiteNoticeController extends Controller
{
    /** A notice starts at this time of the day (West Africa Time) when she picks a day. */
    private const START_TIME = '09:00';

    public function store(SiteNoticeRequest $request): JsonResponse
    {
        $data = $this->notice($request->validated(), null);

        if (Notice::query()->current()->exists()) {
            return response()->json(['message' => 'A notice is already up or scheduled. Take it down first.'], 409);
        }

        Notice::query()->create($data);

        return response()->json(['notice' => NoticeAdmin::props()]);
    }

    public function update(SiteNoticeRequest $request, Notice $notice): JsonResponse
    {
        $notice->update($this->notice($request->validated(), $notice));

        return response()->json(['notice' => NoticeAdmin::props()]);
    }

    /**
     * Takes a notice down: one that is up goes to the earlier list, and one that is scheduled is cancelled.
     */
    public function down(Notice $notice): JsonResponse
    {
        if (! $notice->isCurrent()) {
            return response()->json(['message' => 'That notice has already come down.'], 409);
        }

        if ($notice->starts_at->isFuture()) {
            $notice->delete();
        } else {
            $notice->forceFill(['taken_down_at' => now()])->save();
        }

        return response()->json(['notice' => NoticeAdmin::props()]);
    }

    /**
     * The checked notice (SiteNoticeRequest) with its start and end worked out and the days and times checked against
     * the clock. A notice that is up and kept with "now" keeps its start.
     *
     * @return array{text: string, link_target: string|null, starts_at: CarbonImmutable, ends_at: CarbonImmutable|null}
     */
    private function notice(array $data, ?Notice $editing): array
    {
        $now = CarbonImmutable::now((string) config('eyiwetemi.timezone'));

        if ($data['starts'] === 'now') {
            $startsAt = $editing !== null && $editing->starts_at->lte($now) ? $editing->starts_at->toImmutable() : $now->utc();
        } else {
            if ($data['starts'] < $now->format('Y-m-d')) {
                throw ValidationException::withMessages(['starts' => 'Pick today or a later day.']);
            }

            $startsAt = SitePages::fromWat($data['starts'].' '.self::START_TIME);
        }

        $endsAt = isset($data['ends']) ? SitePages::fromWat($data['ends']['day'].' '.$data['ends']['time']) : null;

        if ($endsAt !== null && $endsAt->lte($startsAt)) {
            throw ValidationException::withMessages(['ends' => 'The end has to be after the start.']);
        }

        if ($endsAt !== null && $endsAt->isPast()) {
            throw ValidationException::withMessages(['ends' => 'The end has to be in the future.']);
        }

        return [
            'text' => $data['text'],
            'link_target' => ($data['link'] ?? '') === '' ? null : $data['link'],
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
        ];
    }
}
