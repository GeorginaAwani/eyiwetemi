<?php

namespace Tests\Feature;

use App\Enums\CollectionKind;
use App\Models\Follow;
use App\Models\Media;
use App\Models\Note;
use App\Models\SitePage;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Work;
use App\Models\WorkItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A public novel with chapters released on the given days ago (oldest first).
     *
     * @param  list<int>  $daysAgo
     */
    private function novel(string $title, array $daysAgo, array $attributes = []): Work
    {
        $work = Work::factory()->novel()->public()->published()->create(['title' => $title, ...$attributes]);

        foreach ($daysAgo as $i => $days) {
            WorkItem::factory()->chapter()->published()->for($work)->create([
                'position' => $i + 1,
                'title' => $i === 0 ? 'The gate in the mud' : null,
                'published_at' => now()->subDays($days),
            ]);
        }

        return $work;
    }

    private function piece(string $kind, string $title, int $daysAgo): Work
    {
        $work = Work::factory()->{$kind}()->public()->published()->create(['title' => $title, 'description' => null]);
        WorkItem::factory()->published()->for($work)->create([
            'type' => 'piece',
            'piece_work_id' => null,
            'title' => null,
            'position' => 1,
            'published_at' => now()->subDays($daysAgo),
            'live_body' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'First line here. And more.']]]]],
            'live_words' => 460,
        ]);

        return $work;
    }

    public function test_the_newest_released_work_leads_and_the_pile_holds_the_next_pieces_and_finished_novels(): void
    {
        $older = $this->novel('Salt Season', [40, 30], ['status' => 'finished']);
        $this->novel('Being written', [20]);
        $collection = Work::factory()->collection(CollectionKind::Poem)->public()->published()->create(['title' => 'Midnight Poems']);
        WorkItem::factory()->published()->for($collection)->create(['type' => 'piece', 'piece_work_id' => null, 'position' => 1, 'published_at' => now()->subDays(4)]);
        $newest = $this->piece('poem', 'Harmattan', 2);
        $this->piece('essay', 'On leaving home twice', 9);

        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Home')
            ->where('hero.title', 'Harmattan')
            ->where('hero.label', 'A poem · '.now('Africa/Lagos')->subDays(2)->format('j M'))
            ->where('hero.actions.0.label', 'Start reading')
            ->where('pile.0.title', 'On leaving home twice')
            ->where('pile.1.title', 'Salt Season')
            ->where('pile.1.sub', 'Novel · 2 chapters')
            ->where('pile.1.meta', 'finished in '.now('Africa/Lagos')->subDays(30)->format('M'))
            ->count('pile', 2)
        );

        $this->assertNotNull($older->fresh());
        $this->assertNotNull($newest->fresh());
    }

    public function test_a_pinned_novel_leads_until_its_date_with_start_and_newest(): void
    {
        $ember = $this->novel('The Ember Gate', [20, 10, 5]);
        $this->piece('poem', 'Harmattan', 1);
        SiteSetting::put('home_pin', ['slug' => $ember->slug, 'until' => now()->addDay()->toIso8601String()]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('hero.title', 'The Ember Gate')
            ->where('hero.label', 'Chapter 3 · '.now('Africa/Lagos')->subDays(5)->format('j M'))
            ->where('hero.actions', [
                ['label' => 'Start from chapter 1', 'href' => '/library/'.$ember->slug.'/1?start', 'style' => 'solid'],
                ['label' => 'Newest: chapter 3', 'href' => '/library/'.$ember->slug.'/3', 'style' => 'link'],
            ])
        );

        SiteSetting::put('home_pin', ['slug' => $ember->slug, 'until' => now()->subMinute()->toIso8601String()]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('hero.title', 'Harmattan'));
    }

    public function test_private_reviewer_and_unreleased_work_never_shows(): void
    {
        $this->novel('Public novel', [3]);
        $this->novel('For reviewers', [1], ['visibility' => 'reviewers']);
        $this->novel('Private', [1], ['visibility' => 'private']);
        $drafted = $this->novel('Public with a draft chapter', [6]);
        WorkItem::factory()->chapter()->for($drafted)->create(['position' => 2]);
        WorkItem::factory()->chapter()->scheduled()->for($drafted)->create(['position' => 3]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('hero.title', 'Public novel')
            ->where('novels.lead.title', 'Public novel')
            ->where('novels.more.0.title', 'Public with a draft chapter')
            ->where('novels.more.0.status.text', '1 chapter')
            ->where('novels.total', 2)
            ->count('pile', 0)
        );
    }

    public function test_the_novel_lead_lists_its_newest_three_chapters_and_its_newest_note(): void
    {
        $novel = $this->novel('Paper Boats', [30, 20, 10, 3]);
        Note::factory()->published()->create(['work_id' => $novel->id, 'live_text' => "Chapter 5 will be late. I'm rewriting it.", 'published_at' => now()->subDay()]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('novels.lead.title', 'Paper Boats')
            ->where('novels.lead.statusLine', 'In progress · 4 chapters so far')
            ->where('novels.lead.chapters.0.label', 'Chapter 4')
            ->where('novels.lead.chapters.0.isNew', true)
            ->where('novels.lead.chapters.2.label', 'Chapter 2')
            ->where('novels.lead.chapters.2.isNew', false)
            ->count('novels.lead.chapters', 3)
            ->where('novels.lead.note.text', "Chapter 5 will be late. I'm rewriting it.")
            ->where('noteLine.text', 'Chapter 5 will be late.')
        );
    }

    public function test_piece_sections_lead_with_the_newest_and_collections_count_once(): void
    {
        $this->piece('story', 'Night bus', 5);
        $this->piece('story', 'The Ferryman', 9);
        $collection = Work::factory()->collection(CollectionKind::Story)->public()->published()->create(['title' => 'Rain Stories']);
        foreach ([20, 15] as $i => $days) {
            WorkItem::factory()->published()->for($collection)->create(['type' => 'piece', 'piece_work_id' => null, 'position' => $i + 1, 'published_at' => now()->subDays($days)]);
        }

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('stories.lead.title', 'Night bus')
            ->where('stories.lead.excerpt', 'First line here. And more.')
            ->where('stories.lead.minutes', 2)
            ->where('stories.more.0.title', 'The Ferryman')
            ->where('stories.more.1.title', 'Rain Stories')
            ->where('stories.more.1.status.text', 'Collection · 2 stories')
            ->where('stories.total', 3)
            ->where('poems', null)
        );
    }

    public function test_a_book_in_print_shows_its_lowest_naira_price_for_the_first_format(): void
    {
        $this->novel('Lead', [1]);
        $salt = $this->novel('Salt Season', [400], ['status' => 'finished']);
        SitePage::factory()->inPrint()->create(['live' => ['books' => [[
            'slug' => $salt->slug,
            'formats' => [
                ['format' => 'Paperback', 'stores' => [
                    ['store' => 'Amazon', 'price' => ['amount' => 1299, 'currency' => 'USD']],
                    ['store' => 'Jumia', 'price' => ['amount' => 900000, 'currency' => 'NGN']],
                    ['store' => 'Roving Heights', 'price' => ['amount' => 850000, 'currency' => 'NGN']],
                ]],
                ['format' => 'Ebook', 'stores' => [['store' => 'Okada Books', 'price' => ['amount' => 300000, 'currency' => 'NGN']]]],
            ],
        ]]]]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('novels.more.0.title', 'Salt Season')
            ->where('novels.more.0.inPrint', '₦8,500')
            ->where('novels.more.0.status', ['icon' => 'check', 'text' => '1 chapter'])
        );
    }

    public function test_a_signed_in_reader_sees_which_novels_in_the_more_row_they_follow(): void
    {
        $this->novel('Lead novel', [1]);
        $followed = $this->novel('Followed novel', [5]);
        $reader = User::factory()->create();
        Follow::factory()->for($reader)->create(['followable_type' => 'work', 'followable_id' => $followed->id]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('novels.more.0.following', false));
        $this->actingAs($reader)->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('novels.more.0.title', 'Followed novel')
            ->where('novels.more.0.following', true)
        );
    }

    public function test_an_empty_site_still_renders(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('hero', null)
            ->where('pile', [])
            ->where('novels', null)
            ->where('noteLine', null)
        );
    }

    public function test_the_page_runs_the_same_queries_however_many_works_its_sections_list(): void
    {
        $this->novel('Lead novel', [30]);
        $this->piece('story', 'Lead story', 3);
        $this->piece('poem', 'Lead poem', 3);
        $this->piece('essay', 'Lead essay', 3);
        $this->get('/');
        $withOneEach = $this->queriesRunBy(fn () => $this->get('/')->assertOk());

        $this->novel('Second novel', [20]);
        $this->novel('Third novel', [10]);
        $this->piece('story', 'Second story', 4);
        $this->piece('story', 'Third story', 5);
        $this->piece('poem', 'Second poem', 4);
        $this->piece('poem', 'Third poem', 5);
        $this->piece('essay', 'Second essay', 4);
        $this->piece('essay', 'Third essay', 5);
        $this->get('/');
        $withThreeEach = $this->queriesRunBy(fn () => $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('novels.more', 2)
            ->has('stories.more', 2)
            ->has('poems.more', 2)
            ->has('essays.more', 2)
        ));

        $this->assertSame($withOneEach, $withThreeEach);
    }

    public function test_the_hero_cover_is_preloaded_at_the_hero_size_with_its_copies(): void
    {
        $media = Media::factory()->create(['path' => 'covers/gate.webp', 'width' => 1200, 'height' => 1800, 'variant_widths' => [120, 240, 480, 960]]);
        $this->novel('The Ember Gate', [1], ['cover_media_id' => $media->id]);

        $this->get('/')->assertOk()->assertSee(
            '<link rel="preload" as="image" href="/storage/covers/gate.webp" fetchpriority="high" imagesrcset="/storage/covers/gate-w120.webp 120w, /storage/covers/gate-w240.webp 240w, /storage/covers/gate-w480.webp 480w, /storage/covers/gate-w960.webp 960w, /storage/covers/gate.webp 1200w" imagesizes="168px">',
            false,
        );
    }

    public function test_a_wide_hero_cover_cropped_to_the_hero_box_is_preloaded_at_its_drawn_width(): void
    {
        $media = Media::factory()->create(['path' => 'covers/gate.webp', 'width' => 960, 'height' => 640, 'variant_widths' => [120, 240, 480]]);
        $this->novel('The Ember Gate', [1], ['cover_media_id' => $media->id]);

        $this->get('/')->assertOk()->assertSee('imagesizes="378px"', false);
    }

    public function test_the_hero_cover_without_copies_is_preloaded_as_the_original_alone(): void
    {
        $media = Media::factory()->create(['path' => 'covers/gate.webp', 'width' => 1200, 'height' => 1800, 'variant_widths' => null]);
        $this->novel('The Ember Gate', [1], ['cover_media_id' => $media->id]);

        $this->get('/')->assertOk()->assertSee(
            '<link rel="preload" as="image" href="/storage/covers/gate.webp" fetchpriority="high">',
            false,
        );
    }
}
