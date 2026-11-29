<?php

namespace Tests\Feature;

use App\Enums\Visibility;
use App\Models\Comment;
use App\Models\Like;
use App\Models\SlugHistory;
use App\Models\User;
use App\Models\Work;
use App\Models\WorkItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\Fluent\AssertableJson;
use Tests\TestCase;

class ReaderCommentsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function novel(int $chapters, array $attributes = []): Work
    {
        $work = Work::factory()->novel()->public()->published()->create(['title' => 'The Ember Gate', 'heading_style' => 'chapter_number', ...$attributes]);

        foreach (range(1, $chapters) as $n) {
            WorkItem::factory()->chapter()->published()->for($work)->create(['position' => $n]);
        }

        return $work;
    }

    public function test_a_chapter_returns_the_comments_its_page_would_draw(): void
    {
        $work = $this->novel(1);
        $item = $work->items()->first();
        $reader = User::factory()->reader()->create(['name' => 'Tolu Ade']);
        $author = User::factory()->author()->create();

        $kept = Comment::factory()->create(['work_id' => $work->id, 'work_item_id' => $item->id, 'user_id' => $reader->id, 'body' => 'The boots!']);
        Comment::factory()->replyTo($kept)->create(['user_id' => $author->id, 'reply_to_user_id' => $reader->id, 'body' => 'They matter.']);
        $gone = Comment::factory()->deleted()->create(['work_id' => $work->id, 'work_item_id' => $item->id]);
        Comment::factory()->replyTo($gone)->create(['user_id' => $author->id, 'body' => 'Read chapter 4.']);
        Comment::factory()->deleted()->create(['work_id' => $work->id, 'work_item_id' => $item->id]);
        Comment::factory()->hidden()->create(['work_id' => $work->id, 'work_item_id' => $item->id]);
        Comment::factory()->review()->create(['work_id' => $work->id, 'work_item_id' => $item->id, 'body' => 'Reviewer note']);

        $this->getJson('/library/'.$work->slug.'/1/comments')->assertOk()->assertJson(fn (AssertableJson $json) => $json
            ->where('count', 3)
            ->where('shown', 3)
            ->where('repliesShown', 4)
            ->count('list', 2)
            ->where('list.0.body', 'The boots!')
            ->where('list.0.replies.0.name', 'Georgina')
            ->where('list.0.replies.0.author', true)
            ->where('list.0.replies.0.replyTo', 'Tolu Ade')
            ->where('list.1.deleted', true)
            ->where('list.1.body', null)
            ->where('list.1.replies.0.body', 'Read chapter 4.'));

        $this->getJson('/library/'.$work->slug.'/comments')->assertNotFound();
    }

    public function test_a_signed_in_reader_sees_the_comments_they_liked(): void
    {
        $work = $this->novel(1);
        $item = $work->items()->first();
        $writer = User::factory()->reader()->create();
        $reader = User::factory()->reader()->create();
        $comment = Comment::factory()->create(['work_id' => $work->id, 'work_item_id' => $item->id, 'user_id' => $writer->id]);
        $reply = Comment::factory()->replyTo($comment)->create(['user_id' => User::factory()->author()->create()->id]);
        Like::factory()->for($reader)->create(['likeable_type' => 'comment', 'likeable_id' => $reply->id]);

        $this->getJson('/library/'.$work->slug.'/1/comments')->assertJson(fn (AssertableJson $json) => $json
            ->where('count', 2)
            ->where('shown', 3)
            ->where('repliesShown', 4)
            ->where('list.0.liked', false)
            ->where('list.0.replies.0.liked', false));

        $this->actingAs($reader)->getJson('/library/'.$work->slug.'/1/comments')->assertJson(fn (AssertableJson $json) => $json
            ->where('count', 2)
            ->where('shown', 3)
            ->where('repliesShown', 4)
            ->where('list.0.liked', false)
            ->where('list.0.replies.0.liked', true));
    }

    public function test_a_single_poem_has_its_comments_at_its_own_address(): void
    {
        $poem = Work::factory()->poem()->public()->published()->create(['title' => 'Harmattan']);
        $piece = WorkItem::factory()->published()->for($poem)->create([
            'type' => 'piece', 'piece_work_id' => null, 'title' => null, 'position' => 1, 'published_at' => now()->subDay(),
        ]);
        Comment::factory()->create(['work_id' => $poem->id, 'work_item_id' => $piece->id, 'body' => 'Lovely.']);

        $this->getJson('/library/'.$poem->slug.'/comments')->assertOk()->assertJson(fn (AssertableJson $json) => $json
            ->where('count', 1)
            ->where('shown', 3)
            ->where('repliesShown', 4)
            ->where('list.0.body', 'Lovely.'));
        $this->getJson('/library/'.$poem->slug.'/1/comments')->assertNotFound();
    }

    public function test_a_chapter_that_is_not_out_has_no_comments(): void
    {
        $work = $this->novel(2);
        $work->items()->where('position', 2)->update(['status' => 'unpublished']);
        WorkItem::factory()->chapter()->for($work)->create(['position' => 3]);

        $this->getJson('/library/'.$work->slug.'/2/comments')->assertNotFound();
        $this->getJson('/library/'.$work->slug.'/3/comments')->assertNotFound();
        $this->getJson('/library/'.$work->slug.'/9/comments')->assertNotFound();
        $this->getJson('/library/'.$work->slug.'/1/comments')->assertOk();
    }

    public function test_a_chapter_in_print_only_has_no_comments(): void
    {
        $work = $this->novel(3, ['title' => 'The Second Rain', 'status' => 'finished', 'free_chapters' => 1]);

        $this->get('/library/'.$work->slug.'/2')->assertRedirect('/library/'.$work->slug.'#in-print');
        $this->getJson('/library/'.$work->slug.'/2/comments')->assertNotFound();
        $this->getJson('/library/'.$work->slug.'/1/comments')->assertOk();
    }

    public function test_a_private_work_has_comments_only_for_its_author_as_the_page_does(): void
    {
        $work = $this->novel(1, ['visibility' => Visibility::Private]);
        $page = '/library/'.$work->slug.'/1';

        $this->get($page)->assertNotFound();
        $this->getJson($page.'/comments')->assertNotFound();

        $this->actingAs(User::factory()->author()->create());
        $this->get($page)->assertOk();
        $this->getJson($page.'/comments')->assertOk();
    }

    public function test_a_reviewers_only_work_has_comments_only_for_its_reviewers_as_the_page_does(): void
    {
        $work = $this->novel(1, ['visibility' => Visibility::Reviewers]);
        $reviewer = User::factory()->reviewer()->create();
        $work->reviewers()->attach($reviewer);
        $page = '/library/'.$work->slug.'/1';

        $this->get($page)->assertNotFound();
        $this->getJson($page.'/comments')->assertNotFound();

        $this->actingAs($reviewer);
        $this->get($page)->assertOk();
        $this->getJson($page.'/comments')->assertOk();

        $this->actingAs(User::factory()->reader()->create());
        $this->get($page)->assertNotFound();
        $this->getJson($page.'/comments')->assertNotFound();
    }

    public function test_an_old_address_moves_to_the_current_comments(): void
    {
        $work = $this->novel(1, ['slug' => 'the-new-name']);
        SlugHistory::query()->create(['sluggable_type' => 'work', 'sluggable_id' => $work->id, 'slug' => 'the-old-name']);

        $this->getJson('/library/the-old-name/1/comments')->assertStatus(301)->assertRedirect('/library/the-new-name/1/comments');
    }

    public function test_the_comments_run_a_small_number_of_queries(): void
    {
        $work = $this->novel(1);
        $item = $work->items()->first();
        $reader = User::factory()->reader()->create();
        $comment = Comment::factory()->create(['work_id' => $work->id, 'work_item_id' => $item->id, 'user_id' => $reader->id]);
        Comment::factory()->replyTo($comment)->create(['user_id' => User::factory()->author()->create()->id]);
        $url = '/library/'.$work->slug.'/1/comments';

        $this->getJson($url);
        $guest = $this->queriesRunBy(fn () => $this->getJson($url)->assertOk());
        $this->assertLessThanOrEqual(5, $guest);

        $this->actingAs($reader);
        $this->getJson($url);
        $signedIn = $this->queriesRunBy(fn () => $this->getJson($url)->assertOk());
        $this->assertLessThanOrEqual(8, $signedIn);
    }
}
