<?php

namespace Tests\Feature\Mcp;

use App\Enums\Visibility;
use App\Enums\WorkKind;
use App\Enums\WorkStatus;
use App\Mcp\Servers\PlanServer;
use App\Mcp\Tools\AddCharacter;
use App\Mcp\Tools\AddPlotPoint;
use App\Mcp\Tools\AddPlotThread;
use App\Mcp\Tools\AddResearch;
use App\Mcp\Tools\AddWorldEntry;
use App\Mcp\Tools\AddWorldGroup;
use App\Mcp\Tools\AppendPlanNotes;
use App\Mcp\Tools\CreateWork;
use App\Mcp\Tools\LinkCharacters;
use App\Mcp\Tools\ListWorks;
use App\Mcp\Tools\ReadPlan;
use App\Mcp\Tools\UpdateCharacter;
use App\Mcp\Tools\UpdateCharacterLink;
use App\Mcp\Tools\UpdatePlanNotes;
use App\Mcp\Tools\UpdatePlotPoint;
use App\Mcp\Tools\UpdateResearch;
use App\Mcp\Tools\UpdateWorldEntry;
use App\Models\Character;
use App\Models\CharacterLink;
use App\Models\PlotPoint;
use App\Models\PlotThread;
use App\Models\ResearchItem;
use App\Models\ResearchTie;
use App\Models\User;
use App\Models\Work;
use App\Models\WorkItem;
use App\Models\WorldEntry;
use App\Models\WorldGroup;
use App\Support\PlanPage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\TestCase;

class PlanServerTest extends TestCase
{
    use RefreshDatabase;

    private User $author;

    private Work $work;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = User::factory()->author()->create();
        $this->work = Work::factory()->novel()->create([
            'title' => 'The Tide House',
            'title_key' => 'the tide house',
            'slug' => 'the-tide-house',
        ]);
    }

    /**
     * @param  class-string  $tool
     * @param  array<string, mixed>  $arguments
     */
    private function callTool(string $tool, array $arguments = [], ?User $as = null): TestResponse
    {
        return PlanServer::actingAs($as ?? $this->author)->tool($tool, ['work' => $this->work->slug] + $arguments);
    }

    /**
     * A second work, with a character, a chapter and a world entry of its own: none of them may be touched from this work.
     *
     * @return array{work: Work, character: Character, chapter: WorkItem, entry: WorldEntry, group: WorldGroup, thread: PlotThread}
     */
    private function otherWork(): array
    {
        $other = Work::factory()->novel()->create(['title' => 'Elsewhere', 'title_key' => 'elsewhere', 'slug' => 'elsewhere']);
        $group = WorldGroup::factory()->for($other)->create();

        return [
            'work' => $other,
            'character' => Character::factory()->for($other)->create(['name' => 'Outsider', 'notes' => null]),
            'chapter' => WorkItem::factory()->for($other)->create(),
            'entry' => WorldEntry::factory()->for($group, 'group')->create(),
            'group' => $group,
            'thread' => PlotThread::factory()->for($other)->create(),
        ];
    }

    public function test_list_works_shows_the_authors_works_with_their_slug_and_status(): void
    {
        $this->callTool(ListWorks::class)
            ->assertOk()
            ->assertStructuredContentPath('works.0.slug', 'the-tide-house')
            ->assertStructuredContentPath('works.0.kind', 'novel')
            ->assertStructuredContentPath('works.0.status', 'in_progress');
    }

    public function test_read_plan_returns_notes_as_plain_text_and_every_record_with_its_id(): void
    {
        $character = Character::factory()->for($this->work)->create([
            'name' => 'Ada',
            'notes' => ['html' => '<p>Keeps bees.</p><p>Says little.</p>'],
        ]);
        $other = Character::factory()->for($this->work)->create(['name' => 'Ben']);
        $link = CharacterLink::factory()->create(['character_id' => $character->id, 'other_character_id' => $other->id, 'label' => 'brother']);
        $thread = PlotThread::factory()->for($this->work)->create(['name' => 'The flood']);
        $chapter = WorkItem::factory()->for($this->work)->create(['title' => 'One']);
        $point = PlotPoint::factory()->for($thread, 'thread')->create(['work_item_id' => $chapter->id, 'text' => 'The river rises.']);
        $this->work->forceFill(['plan_notes' => ['html' => '<p>A house on the coast.</p><p>Told in winter.</p>']])->save();

        $this->callTool(ReadPlan::class)
            ->assertOk()
            ->assertStructuredContentPath('plan.notes', "A house on the coast.\n\nTold in winter.")
            ->assertStructuredContentPath('plan.characters.0.id', $character->id)
            ->assertStructuredContentPath('plan.characters.0.notes', "Keeps bees.\n\nSays little.")
            ->assertStructuredContentPath('plan.characters.0.links.0.id', $link->id)
            ->assertStructuredContentPath('plan.characters.0.links.0.other_character_id', $other->id)
            ->assertStructuredContentPath('plan.plot_threads.0.id', $thread->id)
            ->assertStructuredContentPath('plan.plot_points.0.id', $point->id)
            ->assertStructuredContentPath('plan.plot_points.0.chapter_id', $chapter->id)
            ->assertStructuredContentPath('plan.chapters.0.id', $chapter->id);
    }

    public function test_read_plan_refuses_a_slug_that_is_not_a_work(): void
    {
        PlanServer::actingAs($this->author)
            ->tool(ReadPlan::class, ['work' => 'no-such-work'])
            ->assertHasErrors(['There is no work with the slug “no-such-work”']);
    }

    public function test_create_work_starts_a_private_work_in_progress_with_one_chapter(): void
    {
        $this->callTool(CreateWork::class, ['title' => 'The Lantern Year', 'kind' => 'novel'])
            ->assertOk()
            ->assertStructuredContentPath('slug', 'the-lantern-year');

        $work = Work::query()->where('slug', 'the-lantern-year')->firstOrFail();

        $this->assertSame(WorkKind::Novel, $work->kind);
        $this->assertSame(WorkStatus::InProgress, $work->status);
        $this->assertSame(Visibility::Private, $work->visibility);
        $this->assertCount(1, $work->items);
    }

    public function test_create_work_without_a_title_starts_an_untitled_work_with_the_next_number(): void
    {
        $this->callTool(CreateWork::class, ['kind' => 'poem'])
            ->assertOk()
            ->assertStructuredContentPath('title', 'Untitled #1')
            ->assertStructuredContentPath('slug', 'untitled-1');

        $work = Work::query()->where('slug', 'untitled-1')->firstOrFail();

        $this->assertNull($work->name());
        $this->assertSame(1, $work->untitled_number);
    }

    public function test_create_work_refuses_a_collection_kind_and_a_title_already_taken(): void
    {
        $this->callTool(CreateWork::class, ['title' => 'A Book', 'kind' => 'collection'])
            ->assertHasErrors(['novel, story, poem or essay']);

        $this->callTool(CreateWork::class, ['title' => 'the tide  house', 'kind' => 'story'])
            ->assertHasErrors(['You already have a work called The Tide House.']);

        $this->assertSame(1, Work::query()->count());
    }

    public function test_add_character_uses_the_ascii_name_when_no_typed_form_is_given(): void
    {
        $this->callTool(AddCharacter::class, ['name' => 'Émilie'])
            ->assertOk()
            ->assertStructuredContentPath('name', 'Émilie');

        $character = Character::query()->where('work_id', $this->work->id)->firstOrFail();

        $this->assertSame('Emilie', $character->typed_as);
    }

    public function test_add_character_without_a_name_is_refused(): void
    {
        $this->callTool(AddCharacter::class)->assertHasErrors(['name']);

        $this->assertSame(0, Character::query()->count());
    }

    public function test_update_character_changes_only_the_fields_named_and_clears_on_null(): void
    {
        $character = Character::factory()->for($this->work)->create([
            'name' => 'Ada',
            'typed_as' => 'Ada',
            'role' => 'Pilot',
        ]);

        $this->callTool(UpdateCharacter::class, ['character_id' => $character->id, 'role' => null])
            ->assertOk();

        $character->refresh();

        $this->assertSame('Ada', $character->name);
        $this->assertSame('Ada', $character->typed_as);
        $this->assertNull($character->role);
    }

    public function test_character_notes_are_stored_as_cleaned_paragraphs_from_plain_text(): void
    {
        $character = Character::factory()->for($this->work)->create(['name' => 'Ada']);

        $this->callTool(UpdateCharacter::class, [
            'character_id' => $character->id,
            'notes' => "First para & more <b>bold</b>\n\nSecond line\nstill second",
        ])->assertOk();

        $this->assertSame(
            ['html' => '<p>First para &amp; more &lt;b&gt;bold&lt;/b&gt;</p><p>Second line<br>still second</p>'],
            $character->refresh()->notes,
        );
    }

    public function test_a_character_of_another_work_is_never_updated(): void
    {
        $outsider = $this->otherWork()['character'];

        $this->callTool(UpdateCharacter::class, ['character_id' => $outsider->id, 'name' => 'Changed'])
            ->assertHasErrors(["There is no character {$outsider->id} in this work."]);

        $this->assertSame('Outsider', $outsider->refresh()->name);
    }

    public function test_link_characters_links_both_ways_with_one_label(): void
    {
        $ada = Character::factory()->for($this->work)->create(['name' => 'Ada']);
        $ben = Character::factory()->for($this->work)->create(['name' => 'Ben']);

        $this->callTool(LinkCharacters::class, ['character_id' => $ada->id, 'other_character_id' => $ben->id, 'label' => 'brother'])
            ->assertOk()
            ->assertStructuredContentPath('label', 'brother');

        $this->assertDatabaseHas('character_links', ['character_id' => $ada->id, 'other_character_id' => $ben->id, 'label' => 'brother']);
        $this->assertDatabaseHas('character_links', ['character_id' => $ben->id, 'other_character_id' => $ada->id, 'label' => 'brother']);
    }

    public function test_link_characters_refuses_a_character_from_another_work_and_the_same_character_twice(): void
    {
        $ada = Character::factory()->for($this->work)->create(['name' => 'Ada']);
        $outsider = $this->otherWork()['character'];

        $this->callTool(LinkCharacters::class, ['character_id' => $ada->id, 'other_character_id' => $outsider->id])
            ->assertHasErrors(['other_character_id']);

        $this->callTool(LinkCharacters::class, ['character_id' => $ada->id, 'other_character_id' => $ada->id])
            ->assertHasErrors(['must be different']);

        $this->assertSame(0, CharacterLink::query()->count());
    }

    public function test_update_character_link_relabels_both_ways_and_refuses_a_link_from_another_work(): void
    {
        $ada = Character::factory()->for($this->work)->create(['name' => 'Ada']);
        $ben = Character::factory()->for($this->work)->create(['name' => 'Ben']);
        $link = CharacterLink::factory()->create(['character_id' => $ada->id, 'other_character_id' => $ben->id, 'label' => 'friend']);
        CharacterLink::factory()->create(['character_id' => $ben->id, 'other_character_id' => $ada->id, 'label' => 'friend']);

        $this->callTool(UpdateCharacterLink::class, ['link_id' => $link->id, 'label' => 'rival'])->assertOk();

        $this->assertDatabaseHas('character_links', ['character_id' => $ben->id, 'other_character_id' => $ada->id, 'label' => 'rival']);

        $this->callTool(UpdateCharacterLink::class, ['link_id' => $link->id])
            ->assertHasErrors(['Send a label, or null to clear it.']);

        $outsiderLink = CharacterLink::factory()->create([
            'character_id' => $this->otherWork()['character']->id,
            'other_character_id' => Character::factory()->create()->id,
            'label' => 'stays',
        ]);

        $this->callTool(UpdateCharacterLink::class, ['link_id' => $outsiderLink->id, 'label' => 'changed'])
            ->assertHasErrors(["There is no link {$outsiderLink->id} in this work."]);

        $this->assertDatabaseHas('character_links', ['id' => $outsiderLink->id, 'label' => 'stays']);
    }

    public function test_add_world_group_and_entry_then_update_entry_moves_it_to_the_end_of_another_group(): void
    {
        $this->callTool(AddWorldGroup::class, ['name' => 'Places'])->assertOk();

        $places = WorldGroup::query()->where('work_id', $this->work->id)->orderBy('id')->firstOrFail();
        $festivals = WorldGroup::factory()->for($this->work)->create(['name' => 'Festivals', 'position' => 1]);

        $this->callTool(AddWorldEntry::class, ['group_id' => $places->id, 'name' => 'Salt Harbour'])->assertOk();

        $entry = WorldEntry::query()->where('world_group_id', $places->id)->firstOrFail();

        $this->assertSame('Salt Harbour', $entry->name);

        $this->callTool(UpdateWorldEntry::class, [
            'entry_id' => $entry->id,
            'description' => 'A harbour that floods in spring.',
            'group_id' => $festivals->id,
        ])->assertOk();

        $entry->refresh();

        $this->assertSame('A harbour that floods in spring.', $entry->description);
        $this->assertSame($festivals->id, $entry->world_group_id);
        $this->assertSame(1, $entry->position);
    }

    public function test_add_world_entry_refuses_a_group_from_another_work(): void
    {
        $group = $this->otherWork()['group'];

        $this->callTool(AddWorldEntry::class, ['group_id' => $group->id, 'name' => 'Nowhere'])
            ->assertHasErrors(['group_id']);

        $this->assertDatabaseMissing('world_entries', ['name' => 'Nowhere']);
    }

    public function test_update_world_entry_refuses_an_entry_from_another_work(): void
    {
        $entry = $this->otherWork()['entry'];

        $this->callTool(UpdateWorldEntry::class, ['entry_id' => $entry->id, 'name' => 'Changed'])
            ->assertHasErrors(["There is no world entry {$entry->id} in this work."]);

        $this->assertSame($entry->name, $entry->refresh()->name);
    }

    public function test_add_plot_thread_and_point_on_it_with_a_chapter_of_this_work(): void
    {
        $this->callTool(AddPlotThread::class, ['name' => 'The flood'])
            ->assertOk()
            ->assertStructuredContentPath('colour', 0);

        $thread = PlotThread::query()->where('work_id', $this->work->id)->firstOrFail();
        $chapter = WorkItem::factory()->for($this->work)->create();

        $this->callTool(AddPlotPoint::class, ['thread_id' => $thread->id, 'chapter_id' => $chapter->id, 'text' => 'The river rises.'])
            ->assertOk();

        $this->assertDatabaseHas('plot_points', [
            'plot_thread_id' => $thread->id,
            'work_item_id' => $chapter->id,
            'text' => 'The river rises.',
        ]);
    }

    public function test_add_plot_point_refuses_a_chapter_or_thread_from_another_work(): void
    {
        $other = $this->otherWork();
        $thread = PlotThread::factory()->for($this->work)->create();

        $this->callTool(AddPlotPoint::class, ['thread_id' => $thread->id, 'chapter_id' => $other['chapter']->id, 'text' => 'Wrong chapter.'])
            ->assertHasErrors(['chapter_id']);

        $this->callTool(AddPlotPoint::class, ['thread_id' => $other['thread']->id, 'text' => 'Wrong thread.'])
            ->assertHasErrors(['thread_id']);

        $this->assertSame(0, PlotPoint::query()->count());
    }

    public function test_add_plot_point_without_text_is_refused(): void
    {
        $thread = PlotThread::factory()->for($this->work)->create();

        $this->callTool(AddPlotPoint::class, ['thread_id' => $thread->id])->assertHasErrors(['text']);
    }

    public function test_update_plot_point_can_remove_its_chapter(): void
    {
        $thread = PlotThread::factory()->for($this->work)->create();
        $chapter = WorkItem::factory()->for($this->work)->create();
        $point = PlotPoint::factory()->for($thread, 'thread')->create(['work_item_id' => $chapter->id, 'text' => 'Old.']);

        $this->callTool(UpdatePlotPoint::class, ['point_id' => $point->id, 'chapter_id' => null, 'text' => 'New.'])->assertOk();

        $point->refresh();

        $this->assertNull($point->work_item_id);
        $this->assertSame('New.', $point->text);
    }

    public function test_add_research_adds_a_link_or_a_note_and_refuses_pictures_and_pdfs(): void
    {
        $this->callTool(AddResearch::class, ['kind' => 'link', 'url' => 'https://example.com/tides', 'title' => 'Tide tables'])
            ->assertOk();
        $this->callTool(AddResearch::class, ['kind' => 'note', 'note' => 'Winter light is low.'])->assertOk();

        $this->assertDatabaseHas('research_items', ['work_id' => $this->work->id, 'kind' => 'link', 'url' => 'https://example.com/tides']);
        $this->assertDatabaseHas('research_items', ['work_id' => $this->work->id, 'kind' => 'note', 'note' => 'Winter light is low.']);

        $this->callTool(AddResearch::class, ['kind' => 'file', 'title' => 'Scan'])
            ->assertHasErrors(['Pictures and PDFs are added in the app.']);

        $this->callTool(AddResearch::class, ['kind' => 'link', 'title' => 'No address'])
            ->assertHasErrors(['url']);

        $this->assertSame(2, ResearchItem::query()->count());
    }

    public function test_update_research_ties_only_records_of_this_work(): void
    {
        $character = Character::factory()->for($this->work)->create(['name' => 'Ada']);
        $outsider = $this->otherWork()['character'];
        $item = ResearchItem::factory()->for($this->work)->note()->create();

        $this->callTool(UpdateResearch::class, ['research_id' => $item->id, 'ties' => ["c:{$character->id}"]])->assertOk();

        $this->assertSame(["c:{$character->id}"], $this->tiesOf($item));

        $this->callTool(UpdateResearch::class, ['research_id' => $item->id, 'ties' => ["c:{$outsider->id}"]])
            ->assertHasErrors(['in this work']);

        $this->assertSame(["c:{$character->id}"], $this->tiesOf($item), 'A refused tie list changes nothing.');
    }

    /**
     * The ties as the tools name them (c:ID, e:ID, t:ID, i:ID), read through the plan's own morph map.
     *
     * @return list<string>
     */
    private function tiesOf(ResearchItem $item): array
    {
        $prefixes = array_flip(PlanPage::tieTypes());

        return $item->ties()->orderBy('id')->get()
            ->map(fn (ResearchTie $tie): string => ($prefixes[$tie->tieable_type] ?? '').':'.$tie->tieable_id)
            ->values()
            ->all();
    }

    public function test_update_plan_notes_replaces_the_notes_and_refuses_text_over_the_limit(): void
    {
        $this->work->forceFill(['plan_notes' => ['html' => '<p>Old premise.</p>']])->save();

        $this->callTool(UpdatePlanNotes::class, ['notes' => "A new premise.\n\nWith a second paragraph."])->assertOk();

        $this->assertSame(['html' => '<p>A new premise.</p><p>With a second paragraph.</p>'], $this->work->refresh()->plan_notes);

        $this->callTool(UpdatePlanNotes::class, ['notes' => str_repeat('a', 20001)])
            ->assertHasErrors(['20000 characters']);

        $this->assertSame(['html' => '<p>A new premise.</p><p>With a second paragraph.</p>'], $this->work->refresh()->plan_notes);
    }

    public function test_append_plan_notes_adds_paragraphs_after_the_existing_ones(): void
    {
        $this->work->forceFill(['plan_notes' => ['html' => '<p>Old premise.</p>']])->save();

        $this->callTool(AppendPlanNotes::class, ['notes' => "Added later.\n\nAnd again."])->assertOk();

        $this->assertSame(
            ['html' => '<p>Old premise.</p><p>Added later.</p><p>And again.</p>'],
            $this->work->refresh()->plan_notes,
        );
    }

    public function test_append_plan_notes_refuses_text_that_would_take_the_notes_over_the_limit_or_is_blank(): void
    {
        $this->work->forceFill(['plan_notes' => ['html' => '<p>'.str_repeat('a', 19990).'</p>']])->save();

        $this->callTool(AppendPlanNotes::class, ['notes' => str_repeat('b', 100)])
            ->assertHasErrors(['would go over 20,000 characters']);

        $this->callTool(AppendPlanNotes::class, ['notes' => ''])
            ->assertHasErrors(['Send the text to add.']);

        $this->assertSame(19990 + 7, mb_strlen($this->work->refresh()->plan_notes['html']));
    }

    public function test_a_reader_is_refused_by_every_tool_and_changes_nothing(): void
    {
        $reader = User::factory()->reader()->create();

        $this->callTool(AddCharacter::class, ['name' => 'Intruder'], $reader)
            ->assertHasErrors(['Only the author can use the plan tools.']);

        $this->callTool(ListWorks::class, [], $reader)
            ->assertHasErrors(['Only the author can use the plan tools.']);

        $this->assertSame(0, Character::query()->count());
    }
}
