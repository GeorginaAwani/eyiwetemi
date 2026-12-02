<?php

namespace App\Actions\Plan;

use App\Models\ResearchItem;
use App\Support\ResearchUploads;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * An uploaded picture or PDF goes with its item; a link or note has nothing else to delete.
 */
class DeleteResearchItem
{
    public function handle(ResearchItem $research): void
    {
        $research->loadMissing('media');
        $upload = $research->media && str_starts_with($research->media->path, ResearchUploads::FOLDER.'/') ? $research->media : null;

        DB::transaction(function () use ($research, $upload): void {
            $research->delete();
            $upload?->delete();
        });

        if ($upload !== null) {
            Storage::disk($upload->disk)->delete($upload->path);
        }
    }
}
