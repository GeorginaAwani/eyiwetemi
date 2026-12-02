<?php

namespace App\Mcp\Support;

use App\Models\Work;
use App\Support\PlanPage;
use App\Support\PlanText;

/**
 * A plan as the MCP tools read it: the admin's plan page, renamed to the snake_case names the tools take, with notes as
 * plain text (the form the tools write them in). Ids are included so later edits can point at each record.
 */
class PlanReadout
{
    /**
     * @return array<string, mixed>
     */
    public static function for(Work $work): array
    {
        $plan = PlanPage::props($work);

        return [
            'notes' => PlanText::plainFromHtml($plan['notes']),
            'characters' => array_map(fn (array $character): array => [
                'id' => $character['id'],
                'name' => $character['name'],
                'typed_as' => $character['typedAs'],
                'aliases' => $character['aliases'],
                'role' => $character['role'],
                'notes' => PlanText::plainFromHtml($character['notes']),
                'links' => array_map(fn (array $link): array => [
                    'id' => $link['id'],
                    'other_character_id' => $link['to'],
                    'label' => $link['label'],
                ], $character['links']),
                'point_of_view_chapter_ids' => $character['pov'],
                'appears_in_chapter_ids' => $character['in'],
            ], $plan['chars']),
            'world_groups' => array_map(fn (array $group): array => [
                'id' => $group['id'],
                'name' => $group['name'],
                'entries' => array_map(fn (array $entry): array => [
                    'id' => $entry['id'],
                    'name' => $entry['name'],
                    'typed_as' => $entry['typedAs'],
                    'description' => $entry['description'],
                    'notes' => PlanText::plainFromHtml($entry['notes']),
                    'appears_in_chapter_ids' => $entry['in'],
                ], $group['entries']),
            ], $plan['groups']),
            'plot_threads' => array_map(fn (array $thread): array => [
                'id' => $thread['id'],
                'name' => $thread['name'],
                'colour' => $thread['colour'],
            ], $plan['threads']),
            'plot_points' => array_map(fn (array $point): array => [
                'id' => $point['id'],
                'thread_id' => $point['thread'],
                'chapter_id' => $point['item'],
                'text' => $point['text'],
            ], $plan['points']),
            'research' => array_map(fn (array $item): array => [
                'id' => $item['id'],
                'kind' => $item['kind'],
                'title' => $item['title'],
                'url' => $item['url'],
                'note' => $item['note'],
                'ties' => $item['ties'],
            ], $plan['research']),
            'chapters' => array_map(fn (array $chapter): array => [
                'id' => $chapter['id'],
                'number' => $chapter['number'],
                'title' => $chapter['title'],
                'part' => $chapter['part'],
                'written' => $chapter['written'],
            ], $plan['chapters']),
        ];
    }
}
