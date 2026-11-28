<?php

namespace App\Console\Commands;

use App\Models\Media;
use App\Models\Work;
use App\Support\ImageStore;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

#[Signature('eyiwetemi:cover-sizes')]
#[Description('Make the smaller WebP copies of every work cover that does not have them yet')]
class CoverSizes extends Command
{
    public function handle(): int
    {
        $sized = 0;
        $upToDate = 0;
        $missing = 0;
        $unreadable = 0;

        $covers = Media::query()
            ->whereIn('id', Work::query()->whereNotNull('cover_media_id')->select('cover_media_id'))
            ->lazyById();

        foreach ($covers as $media) {
            if (! Storage::disk($media->disk)->exists($media->path)) {
                $missing++;
                $this->warn('Original missing: '.$media->path);

                continue;
            }

            try {
                $written = ImageStore::makeVariants($media);
            } catch (RuntimeException $exception) {
                $unreadable++;
                $this->warn($exception->getMessage());

                continue;
            }

            if ($written > 0) {
                $sized++;
            } else {
                $upToDate++;
            }
        }

        $this->info("Sized {$sized} covers; {$upToDate} already had their copies; {$missing} missing originals; {$unreadable} unreadable.");

        return self::SUCCESS;
    }
}
