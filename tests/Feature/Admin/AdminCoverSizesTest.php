<?php

namespace Tests\Feature\Admin;

use App\Models\Media;
use App\Models\User;
use App\Models\Work;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCoverSizesTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = User::factory()->author()->create();
    }

    private function adminUrl(string $path): string
    {
        return 'http://'.config('eyiwetemi.admin_domain').$path;
    }

    /**
     * The author, signed in on the admin host after the admin's own sign-in.
     */
    private function asAdmin(): static
    {
        return $this->actingAs($this->author)->withSession(['admin.verified' => true]);
    }

    /**
     * The address of one smaller copy, as the disk stores it: `covers/x.webp` gives `covers/x-w480.webp`.
     */
    private function copyPath(Media $media, int $width): string
    {
        return str_replace('.webp', '-w'.$width.'.webp', $media->path);
    }

    private function storedWidth(Media $media, string $path): int
    {
        return imagesx(imagecreatefromstring(Storage::disk($media->disk)->get($path)));
    }

    public function test_an_uploaded_cover_gets_a_copy_at_each_width_narrower_than_its_original(): void
    {
        Storage::fake(config('eyiwetemi.media_disk'));
        Work::factory()->create(['title' => 'The Tide House', 'title_key' => 'the tide house', 'slug' => 'the-tide-house']);

        $this->asAdmin()->postJson($this->adminUrl('/works/the-tide-house/cover'), [
            'cover' => UploadedFile::fake()->image('c.jpg', 2400, 3600),
        ])->assertOk();

        $media = Media::query()->sole();

        $this->assertSame([120, 240, 480, 960], $media->variant_widths);
        Storage::disk($media->disk)->assertExists($this->copyPath($media, 120));
        $this->assertSame(120, $this->storedWidth($media, $this->copyPath($media, 120)));
        $this->assertSame(960, $this->storedWidth($media, $this->copyPath($media, 960)));
    }

    public function test_a_cover_gets_no_copy_wider_than_itself(): void
    {
        Storage::fake(config('eyiwetemi.media_disk'));
        Work::factory()->create(['title' => 'The Tide House', 'title_key' => 'the tide house', 'slug' => 'the-tide-house']);

        $this->asAdmin()->postJson($this->adminUrl('/works/the-tide-house/cover'), [
            'cover' => UploadedFile::fake()->image('c.jpg', 300, 450),
        ])->assertOk();

        $media = Media::query()->sole();

        $this->assertSame([120, 240], $media->variant_widths);
        Storage::disk($media->disk)->assertMissing($this->copyPath($media, 480));
    }

    public function test_replacing_a_cover_deletes_the_old_picture_and_all_its_copies(): void
    {
        Storage::fake(config('eyiwetemi.media_disk'));
        Work::factory()->create(['title' => 'The Tide House', 'title_key' => 'the tide house', 'slug' => 'the-tide-house']);

        $this->asAdmin()->postJson($this->adminUrl('/works/the-tide-house/cover'), [
            'cover' => UploadedFile::fake()->image('first.jpg', 2400, 3600),
        ])->assertOk();
        $old = Media::query()->sole();

        $this->asAdmin()->postJson($this->adminUrl('/works/the-tide-house/cover'), [
            'cover' => UploadedFile::fake()->image('second.jpg', 2400, 3600),
        ])->assertOk();
        $new = Media::query()->whereKeyNot($old->id)->sole();

        Storage::disk($old->disk)->assertMissing($old->path);
        foreach ($old->variant_widths as $width) {
            Storage::disk($old->disk)->assertMissing($this->copyPath($old, $width));
        }
        foreach ($new->variant_widths as $width) {
            Storage::disk($new->disk)->assertExists($this->copyPath($new, $width));
        }
    }

    public function test_removing_a_cover_deletes_its_copies_with_the_picture(): void
    {
        Storage::fake(config('eyiwetemi.media_disk'));
        Work::factory()->create(['title' => 'The Tide House', 'title_key' => 'the tide house', 'slug' => 'the-tide-house']);

        $this->asAdmin()->postJson($this->adminUrl('/works/the-tide-house/cover'), [
            'cover' => UploadedFile::fake()->image('c.jpg', 2400, 3600),
        ])->assertOk();
        $media = Media::query()->sole();

        $this->asAdmin()->deleteJson($this->adminUrl('/works/the-tide-house/cover'))->assertOk();

        foreach ([120, 240, 480, 960] as $width) {
            Storage::disk($media->disk)->assertMissing($this->copyPath($media, $width));
        }
    }
}
