<?php

namespace Tests\Feature;

use App\Enums\Visibility;
use App\Models\Notice;
use App\Models\SiteSetting;
use App\Models\Work;
use App\Support\SiteCache;
use App\Support\SiteSharing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SiteCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_saved_contact_shows_on_the_very_next_page(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('site.email', 'hello@eyiwetemi.com'));

        SiteSetting::put('contact', ['email' => 'write@example.com']);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('site.email', 'write@example.com'));
    }

    public function test_a_work_published_or_taken_private_changes_the_library_count_at_once(): void
    {
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('site.library.all', 0));

        $work = Work::factory()->story()->public()->published()->create();

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('site.library.story', 1)->where('site.library.all', 1));

        $work->update(['visibility' => Visibility::Private]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('site.library.all', 0));
    }

    public function test_a_notice_taken_down_leaves_the_next_page_at_once(): void
    {
        $notice = Notice::factory()->create(['text' => 'Readings on Friday.']);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('notice.text', 'Readings on Friday.'));

        $notice->update(['taken_down_at' => now()]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('notice', null));
    }

    public function test_a_notice_that_starts_by_the_clock_alone_shows_once_the_kept_copy_runs_out(): void
    {
        Notice::factory()->create(['text' => 'Readings start soon.', 'starts_at' => now()->addSeconds(30)]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('notice', null));

        $this->travel(SiteCache::TTL + 1)->seconds();
        // The next page is a new request: drop this request's copy, as Octane and queue workers do between requests and jobs.
        $this->app->forgetScopedInstances();

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('notice.text', 'Readings start soon.'));
    }

    public function test_a_saved_share_line_shows_in_the_link_preview_at_once(): void
    {
        $this->assertSame('Everything here is free to read.', SiteSharing::siteLine());

        SiteSharing::change(null, ['line' => 'Stories for the rain.']);

        $this->assertSame('Stories for the rain.', SiteSharing::siteLine());
    }

    public function test_a_second_page_reads_the_site_pieces_from_the_kept_copy(): void
    {
        $this->get('/');

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/library')->assertOk();
        $queries = collect(DB::getQueryLog())->pluck('query')->all();
        DB::disableQueryLog();
        DB::flushQueryLog();

        $this->assertSame([], array_values(array_filter($queries, fn (string $query): bool => str_contains($query, 'site_settings') || str_contains($query, 'notices'))));
    }
}
