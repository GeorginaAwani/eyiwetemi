<?php

namespace Tests\Feature\Support;

use App\Models\Media;
use App\Models\Work;
use App\Support\WorkPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkPresenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_cover_with_copies_lists_each_copy_and_then_the_original_at_its_own_width(): void
    {
        $media = Media::factory()->create([
            'path' => 'covers/tide-house.webp',
            'width' => 1200,
            'height' => 1800,
            'variant_widths' => [120, 240, 480, 960],
        ]);
        $work = Work::factory()->create(['cover_media_id' => $media->id]);

        $cover = WorkPresenter::cover($work->load('cover'));

        $this->assertSame(
            '/storage/covers/tide-house-w120.webp 120w, /storage/covers/tide-house-w240.webp 240w, /storage/covers/tide-house-w480.webp 480w, /storage/covers/tide-house-w960.webp 960w, /storage/covers/tide-house.webp 1200w',
            $cover['srcset'],
        );
        $this->assertSame('/storage/covers/tide-house.webp', $cover['src']);
        $this->assertSame(1200, $cover['width']);
        $this->assertSame(1800, $cover['height']);
    }

    public function test_the_thumbnail_of_a_cover_with_copies_is_its_smallest_copy(): void
    {
        $media = Media::factory()->create([
            'path' => 'covers/tide-house.webp',
            'width' => 1200,
            'height' => 1800,
            'variant_widths' => [240, 120, 480],
        ]);
        $work = Work::factory()->create(['cover_media_id' => $media->id]);

        $this->assertSame('/storage/covers/tide-house-w120.webp', WorkPresenter::cover($work->load('cover'))['small']);
    }

    public function test_a_cover_without_copies_falls_back_to_the_original_at_every_size(): void
    {
        $media = Media::factory()->create([
            'path' => 'covers/tide-house.webp',
            'width' => 1200,
            'height' => 1800,
            'variant_widths' => null,
        ]);
        $work = Work::factory()->create(['cover_media_id' => $media->id]);

        $cover = WorkPresenter::cover($work->load('cover'));

        $this->assertNull($cover['srcset']);
        $this->assertSame('/storage/covers/tide-house.webp', $cover['src']);
        $this->assertSame('/storage/covers/tide-house.webp', $cover['small']);
        $this->assertSame(1200, $cover['width']);
        $this->assertSame(1800, $cover['height']);
    }

    public function test_a_cover_loaded_with_only_its_address_falls_back_to_the_original(): void
    {
        $media = Media::factory()->create(['path' => 'covers/gate.webp', 'width' => 1200, 'height' => 1800, 'variant_widths' => [120, 240]]);
        $partial = Media::query()->find($media->id, ['id', 'disk', 'path']);

        $picture = WorkPresenter::picture($partial);

        $this->assertSame('/storage/covers/gate.webp', $picture['src']);
        $this->assertNull($picture['srcset']);
        $this->assertNull($picture['width']);
    }

    public function test_a_work_without_a_cover_has_no_picture_but_keeps_its_colour(): void
    {
        $work = Work::factory()->create(['cover_media_id' => null, 'cover_color' => '#977AA0']);

        $cover = WorkPresenter::cover($work->load('cover'));

        $this->assertNull($cover['src']);
        $this->assertNull($cover['srcset']);
        $this->assertNull($cover['width']);
        $this->assertNull($cover['small']);
        $this->assertSame('#977AA0', $cover['color']);
    }
}
