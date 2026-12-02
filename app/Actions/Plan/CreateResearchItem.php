<?php

namespace App\Actions\Plan;

use App\Enums\ResearchKind;
use App\Models\Media;
use App\Models\ResearchItem;
use App\Models\User;
use App\Models\Work;
use App\Support\ImageStore;
use App\Support\PlanText;
use App\Support\ResearchUploads;
use App\Support\SafeFetch;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * A research item: a link (its page's title, or its host when the page can't be read), a note, or a picture or PDF
 * kept as it was sent. An upload comes with its file.
 */
class CreateResearchItem
{
    /**
     * @param  array{kind: string, url?: string|null, title?: string|null, note?: string|null}  $data
     */
    public function handle(Work $work, array $data, User $by, ?UploadedFile $file = null): ResearchItem
    {
        $kind = (string) $data['kind'];
        $isUpload = in_array($kind, ['img', 'file'], true);

        $title = PlanText::nullable($data['title'] ?? null);
        $url = null;
        $media = null;

        if ($kind === 'link') {
            $url = $data['url'];
            $title ??= $this->linkTitle($url);
        }

        if ($isUpload) {
            $media = $kind === 'img'
                ? ImageStore::store($file, ResearchUploads::FOLDER, ResearchUploads::IMAGE_SIDE, $by, 'file')
                : $this->storePdf($file, $by);
            $title ??= Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 300, '');
        }

        return ResearchItem::query()->create([
            'work_id' => $work->id,
            'kind' => match ($kind) {
                'link' => ResearchKind::Link,
                'note' => ResearchKind::Note,
                'img' => ResearchKind::Image,
                default => ResearchKind::File,
            },
            'title' => $title,
            'url' => $url,
            'note' => PlanText::nullable($data['note'] ?? null),
            'media_id' => $media?->id,
            'position' => (int) $work->researchItems()->max('position') + 1,
        ]);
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
        $path = Storage::disk($disk)->putFileAs(ResearchUploads::FOLDER, $file, Str::uuid().'.pdf', 'public');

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
