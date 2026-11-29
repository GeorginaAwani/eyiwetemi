<?php

namespace App\Http\Controllers\Admin\Plan;

use App\Enums\ResearchKind;
use App\Http\Requests\Admin\StoreResearchItemRequest;
use App\Http\Requests\Admin\UpdateResearchItemRequest;
use App\Models\Media;
use App\Models\ResearchItem;
use App\Models\User;
use App\Models\Work;
use App\Models\WorldEntry;
use App\Support\ImageStore;
use App\Support\PlanPage;
use App\Support\SafeFetch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * The Plan tab's research: links, notes, pictures and PDFs, edited and deleted with their uploads, and tied to characters,
 * entries, threads and chapters.
 */
class ResearchController extends PlanEditController
{
    /** Uploaded research files live under this folder; only those are deleted with their item. */
    public const RESEARCH_FOLDER = 'research';

    /** Pictures in research are made no bigger than this on their longest side. */
    private const RESEARCH_IMAGE_SIDE = 2000;

    /**
     * A link keeps its page title (or its host when the page can't be read); a picture or PDF is kept as it is.
     */
    public function store(StoreResearchItemRequest $request, Work $work): JsonResponse
    {
        $kind = (string) $request->input('kind');
        $isUpload = in_array($kind, ['img', 'file'], true);

        $data = $request->validated();

        $title = $this->nullable($data['title'] ?? null);
        $url = null;
        $media = null;

        if ($kind === 'link') {
            $url = $data['url'];
            $title ??= $this->linkTitle($url);
        }

        if ($isUpload) {
            $file = $request->file('file');
            $media = $kind === 'img'
                ? ImageStore::store($file, self::RESEARCH_FOLDER, self::RESEARCH_IMAGE_SIDE, $request->user(), 'file')
                : $this->storePdf($file, $request->user());
            $title ??= Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 300, '');
        }

        ResearchItem::query()->create([
            'work_id' => $work->id,
            'kind' => match ($kind) {
                'link' => ResearchKind::Link,
                'note' => ResearchKind::Note,
                'img' => ResearchKind::Image,
                default => ResearchKind::File,
            },
            'title' => $title,
            'url' => $url,
            'note' => $this->nullable($data['note'] ?? null),
            'media_id' => $media?->id,
            'position' => (int) $work->researchItems()->max('position') + 1,
        ]);

        return $this->plan($work, 201);
    }

    /**
     * Ties are replaced as a whole when sent; the ones that point outside this work are refused before anything changes.
     */
    public function update(UpdateResearchItemRequest $request, Work $work, ResearchItem $research): JsonResponse
    {
        $data = $request->validated();

        $targets = array_key_exists('ties', $data) ? $this->tieTargets($work, $data['ties']) : null;

        DB::transaction(function () use ($research, $data, $targets): void {
            if (array_key_exists('title', $data)) {
                $research->title = $this->nullable($data['title']);
            }

            if (array_key_exists('url', $data)) {
                $research->url = $data['url'];
            }

            if (array_key_exists('note', $data)) {
                $research->note = $this->nullable($data['note']);
            }

            $research->save();

            if ($targets !== null) {
                $research->ties()->delete();

                foreach ($targets as $target) {
                    $research->ties()->create($target);
                }
            }
        });

        return $this->plan($work);
    }

    /**
     * An uploaded picture or PDF goes with its item; a link or note has nothing else to delete.
     */
    public function destroy(Work $work, ResearchItem $research): JsonResponse
    {
        abort_unless($research->work_id === $work->id, 404);

        $research->loadMissing('media');
        $upload = $research->media && str_starts_with($research->media->path, self::RESEARCH_FOLDER.'/') ? $research->media : null;

        DB::transaction(function () use ($research, $upload): void {
            $research->delete();
            $upload?->delete();
        });

        if ($upload !== null) {
            Storage::disk($upload->disk)->delete($upload->path);
        }

        return $this->plan($work);
    }

    /**
     * Research ties as rows, each id checked to belong to this work.
     *
     * @param  list<string>  $ties
     * @return list<array{tieable_type: string, tieable_id: int}>
     */
    private function tieTargets(Work $work, array $ties): array
    {
        $ids = static fn ($query): array => $query->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $owned = [
            'c' => $ids($work->characters()),
            'e' => $ids(WorldEntry::query()->whereIn('world_group_id', $work->worldGroups()->select('id'))),
            't' => $ids($work->plotThreads()),
            'i' => $ids($work->items()),
        ];
        $types = PlanPage::tieTypes();
        $targets = [];

        foreach (array_unique($ties) as $tie) {
            [$prefix, $id] = explode(':', $tie, 2);

            if (! in_array((int) $id, $owned[$prefix], true)) {
                throw ValidationException::withMessages(['ties' => 'One of those isn’t in this work.']);
            }

            $targets[] = ['tieable_type' => $types[$prefix], 'tieable_id' => (int) $id];
        }

        return $targets;
    }

    /**
     * The page's own title, or its host when the page can't be fetched or has no title.
     */
    private function linkTitle(string $url): string
    {
        try {
            $response = SafeFetch::get($url, 4);

            if ($response->successful() && preg_match('#<title[^>]*>(.*?)</title>#is', $response->body(), $matches) === 1) {
                $title = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8')));

                if ($title !== '') {
                    return mb_substr($title, 0, 300);
                }
            }
        } catch (Throwable) {
        }

        return mb_substr((string) (parse_url($url, PHP_URL_HOST) ?: $url), 0, 300);
    }

    /**
     * A PDF kept as it was sent, under the research folder on the media disk.
     */
    private function storePdf(UploadedFile $file, User $by): Media
    {
        $disk = (string) config('eyiwetemi.media_disk');
        $path = Storage::disk($disk)->putFileAs(self::RESEARCH_FOLDER, $file, Str::uuid().'.pdf', 'public');

        if ($path === false) {
            throw ValidationException::withMessages(['file' => 'That file couldn’t be saved. Try again.']);
        }

        return Media::query()->create([
            'disk' => $disk,
            'path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'mime' => 'application/pdf',
            'size' => $file->getSize(),
            'uploaded_by' => $by->id,
        ]);
    }
}
