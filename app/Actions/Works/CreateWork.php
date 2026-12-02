<?php

namespace App\Actions\Works;

use App\Enums\CollectionKind;
use App\Enums\HeadingStyle;
use App\Enums\PublishStatus;
use App\Enums\Visibility;
use App\Enums\WorkItemType;
use App\Enums\WorkKind;
use App\Enums\WorkStatus;
use App\Models\Series;
use App\Models\Work;
use App\Support\WorksAdmin;
use Illuminate\Support\Facades\DB;

/**
 * A new work, always private and in progress, with one blank chapter or piece. Collections are joined by the caller,
 * in the same transaction.
 */
class CreateWork
{
    /**
     * @param  array{title: string, kind: string, collection_kind?: string|null, series_id?: int|string|null}  $data
     */
    public function handle(array $data): Work
    {
        $kind = WorkKind::from($data['kind']);

        return DB::transaction(function () use ($data, $kind): Work {
            $title = WorksAdmin::cleanTitle($data['title']);
            $series = $kind === WorkKind::Novel && ! empty($data['series_id']) ? Series::query()->find($data['series_id']) : null;

            $work = Work::query()->create([
                'kind' => $kind,
                'collection_kind' => $kind === WorkKind::Collection ? CollectionKind::from($data['collection_kind'] ?? 'story') : null,
                'title' => $title,
                'title_key' => WorksAdmin::titleKey($title),
                'slug' => WorksAdmin::slugFor($title),
                'status' => WorkStatus::InProgress,
                'visibility' => Visibility::Private,
                'series_id' => $series?->id,
                'series_position' => $series ? $series->works()->max('series_position') + 1 : null,
                'cover_color' => WorksAdmin::NEW_COLOURS[array_rand(WorksAdmin::NEW_COLOURS)],
                'heading_style' => $kind === WorkKind::Novel ? HeadingStyle::ChapterWordLower : null,
            ]);

            $work->items()->forceCreate([
                'type' => $kind === WorkKind::Novel ? WorkItemType::Chapter : WorkItemType::Piece,
                'position' => 1,
                'status' => PublishStatus::Draft,
                'draft_saved_at' => now(),
            ]);

            return $work;
        });
    }
}
