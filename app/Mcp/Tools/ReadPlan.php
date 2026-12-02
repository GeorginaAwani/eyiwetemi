<?php

namespace App\Mcp\Tools;

use App\Mcp\Support\PlanReadout;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('read_plan')]
#[Description('Read a work\'s whole plan before changing it: notes, characters with their links, world groups and entries, plot threads and points, research with its ties, and the chapters. Every record has an id the edit tools take. Notes are plain text, with a blank line between paragraphs. Poems have no plan.')]
#[IsReadOnly]
class ReadPlan extends PlanTool
{
    protected function perform(Request $request): Response|ResponseFactory
    {
        $work = $this->work($request);

        return Response::structured([
            'work' => [
                'title' => $work->title,
                'slug' => $work->slug,
                'kind' => $work->kind->value,
            ],
            'plan' => PlanReadout::for($work),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'work' => $schema->string()
                ->description('The work\'s slug, from list_works.')
                ->required(),
        ];
    }
}
