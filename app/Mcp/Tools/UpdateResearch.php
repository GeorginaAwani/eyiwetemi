<?php

namespace App\Mcp\Tools;

use App\Actions\Plan\UpdateResearchItem as UpdateResearchItemAction;
use App\Http\Requests\Admin\UpdateResearchItemRequest;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('update_research')]
#[Description('Change a research item. Send only the fields to change; null clears title or note. ties replaces what it is tied to: c:<id> for a character, e:<id> for a world entry, t:<id> for a plot thread, i:<id> for a chapter, with the ids from read_plan. Send an empty list to tie it to nothing.')]
class UpdateResearch extends PlanTool
{
    protected function perform(Request $request): Response|ResponseFactory
    {
        $work = $this->work($request);
        $research = $this->owned($work->researchItems(), $request, 'research_id', 'research item');

        $data = $this->validated(
            UpdateResearchItemRequest::class,
            $this->sent($request, ['title' => 'title', 'url' => 'url', 'note' => 'note', 'ties' => 'ties']),
            $work,
        );
        $updated = app(UpdateResearchItemAction::class)->handle($work, $research, $data);

        return Response::structured([
            'id' => $updated->id,
            'title' => $updated->title,
            'url' => $updated->url,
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
            'research_id' => $schema->integer()
                ->description('The research item\'s id, from read_plan.')
                ->required(),
            'title' => $schema->string()
                ->nullable()
                ->description('The title. Null clears it.'),
            'url' => $schema->string()
                ->description('The page\'s address (http or https). A link keeps one.'),
            'note' => $schema->string()
                ->nullable()
                ->description('Plain text. Null clears it.'),
            'ties' => $schema->array()
                ->items($schema->string())
                ->description('The full list of what it is tied to, such as ["c:12", "t:3"].'),
        ];
    }
}
