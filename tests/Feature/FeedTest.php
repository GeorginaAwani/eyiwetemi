<?php

namespace Tests\Feature;

use App\Enums\WorkItemType;
use App\Models\Note;
use App\Models\Work;
use App\Models\WorkItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A public story out, with no description so its text comes from its first piece.
     */
    private function story(string $title): Work
    {
        $story = Work::factory()->story()->public()->published()->create(['title' => $title, 'description' => null]);

        WorkItem::factory()->published()->for($story)->create([
            'type' => WorkItemType::Piece,
            'title' => null,
            'position' => 1,
            'live_body' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => "{$title} opens here."]]]]],
            'live_text' => "{$title} opens here.",
            'published_at' => now()->subDay(),
        ]);

        return $story;
    }

    public function test_the_feed_runs_the_same_queries_however_many_stories_it_lists(): void
    {
        $this->story('Story one');
        $this->get('/feed');
        $withOne = $this->queriesRunBy(fn () => $this->get('/feed')->assertOk()->assertSee('Story one opens here.', false));

        foreach (range(2, 8) as $n) {
            $this->story("Story {$n}");
        }
        $this->get('/feed');
        $withMany = $this->queriesRunBy(fn () => $this->get('/feed')->assertOk()->assertSee('Story 8 opens here.', false));

        $this->assertSame($withOne, $withMany);
    }

    public function test_a_kept_feed_runs_no_queries_until_a_story_is_published(): void
    {
        $this->story('Story one');
        $this->get('/feed');

        $kept = $this->queriesRunBy(fn () => $this->get('/feed')->assertOk()->assertSee('Story one opens here.', false));
        $this->assertSame(0, $kept);

        $this->story('Story two');

        $this->get('/feed')->assertOk()->assertSee('Story two opens here.', false);
    }

    public function test_a_note_published_shows_in_the_feed_at_once(): void
    {
        $this->get('/feed')->assertOk()->assertDontSee('A note about rain', false);

        Note::factory()->published()->create(['live_text' => 'A note about rain.']);

        $this->get('/feed')->assertOk()->assertSee('A note about rain', false);
    }

    public function test_the_feeds_share_a_sixty_a_minute_allowance_that_search_does_not_use_up(): void
    {
        foreach (range(1, 60) as $_) {
            $this->get('/feed')->assertOk();
        }

        $this->get('/feed')->assertStatus(429);
        $this->get('/rss')->assertStatus(429);
        $this->getJson('/search?q=rain')->assertOk();
    }
}
