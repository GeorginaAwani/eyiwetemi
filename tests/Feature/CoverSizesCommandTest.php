<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CoverSizesCommandTest extends TestCase
{
    use RefreshDatabase;

    private function webp(int $width, int $height): string
    {
        ob_start();
        imagewebp(imagecreatetruecolor($width, $height), null, 84);

        return (string) ob_get_clean();
    }

    /**
     * A picture on the media disk that a work uses as its cover, with no smaller copies yet.
     */
    private function coverWithoutCopies(string $path): Media
    {
        $media = Media::factory()->create([
            'path' => $path,
            'mime' => 'image/webp',
            'width' => 1200,
            'height' => 1800,
        ]);
        Storage::disk($media->disk)->put($media->path, $this->webp(1200, 1800));
        Work::factory()->create(['cover_media_id' => $media->id]);

        return $media;
    }

    private function copyPath(Media $media, int $width): string
    {
        return str_replace('.webp', '-w'.$width.'.webp', $media->path);
    }

    public function test_the_command_makes_each_missing_copy_of_a_work_cover(): void
    {
        Storage::fake(config('eyiwetemi.media_disk'));
        $media = $this->coverWithoutCopies('covers/tide-house.webp');

        $this->artisan('eyiwetemi:cover-sizes')
            ->expectsOutput('Sized 1 covers; 0 already had their copies; 0 missing originals; 0 unreadable.')
            ->assertSuccessful();

        $this->assertSame([120, 240, 480, 960], $media->fresh()->variant_widths);
        foreach ([120, 240, 480, 960] as $width) {
            Storage::disk($media->disk)->assertExists($this->copyPath($media, $width));
        }
    }

    public function test_a_cover_stored_without_its_size_gets_its_size_recorded(): void
    {
        Storage::fake(config('eyiwetemi.media_disk'));
        $media = $this->coverWithoutCopies('covers/tide-house.webp');
        $media->forceFill(['width' => null, 'height' => null])->save();

        $this->artisan('eyiwetemi:cover-sizes')->assertSuccessful();

        $this->assertSame([1200, 1800], [$media->fresh()->width, $media->fresh()->height]);
    }

    public function test_running_the_command_again_writes_no_copies(): void
    {
        Storage::fake(config('eyiwetemi.media_disk'));
        $media = $this->coverWithoutCopies('covers/tide-house.webp');
        $this->artisan('eyiwetemi:cover-sizes')->assertSuccessful();

        $this->artisan('eyiwetemi:cover-sizes')
            ->expectsOutput('Sized 0 covers; 1 already had their copies; 0 missing originals; 0 unreadable.')
            ->assertSuccessful();

        $this->assertSame([120, 240, 480, 960], $media->fresh()->variant_widths);
    }

    public function test_a_cover_whose_picture_file_is_gone_is_reported_and_the_others_are_still_made(): void
    {
        Storage::fake(config('eyiwetemi.media_disk'));
        $missing = Media::factory()->create(['path' => 'covers/gone.webp', 'mime' => 'image/webp', 'width' => 1200, 'height' => 1800]);
        Work::factory()->create(['cover_media_id' => $missing->id]);
        $present = $this->coverWithoutCopies('covers/tide-house.webp');

        $this->artisan('eyiwetemi:cover-sizes')
            ->expectsOutput('Sized 1 covers; 0 already had their copies; 1 missing originals; 0 unreadable.')
            ->assertSuccessful();

        $this->assertNull($missing->fresh()->variant_widths);
        Storage::disk($present->disk)->assertExists($this->copyPath($present, 120));
    }

    public function test_a_picture_that_no_work_uses_as_its_cover_gets_no_copies(): void
    {
        Storage::fake(config('eyiwetemi.media_disk'));
        $orphan = Media::factory()->create(['path' => 'images/note.webp', 'mime' => 'image/webp', 'width' => 1200, 'height' => 1800]);
        Storage::disk($orphan->disk)->put($orphan->path, $this->webp(1200, 1800));

        $this->artisan('eyiwetemi:cover-sizes')
            ->expectsOutput('Sized 0 covers; 0 already had their copies; 0 missing originals; 0 unreadable.')
            ->assertSuccessful();

        $this->assertNull($orphan->fresh()->variant_widths);
        Storage::disk($orphan->disk)->assertMissing($this->copyPath($orphan, 120));
    }

    public function test_a_cover_that_cannot_be_read_is_reported_and_skipped(): void
    {
        Storage::fake(config('eyiwetemi.media_disk'));
        $media = Media::factory()->create(['path' => 'covers/broken.webp', 'mime' => 'image/webp', 'width' => 1200, 'height' => 1800]);
        Storage::disk($media->disk)->put($media->path, 'not a picture');
        Work::factory()->create(['cover_media_id' => $media->id]);

        $this->artisan('eyiwetemi:cover-sizes')
            ->expectsOutput('Sized 0 covers; 0 already had their copies; 0 missing originals; 1 unreadable.')
            ->assertSuccessful();

        $this->assertNull($media->fresh()->variant_widths);
    }
}
