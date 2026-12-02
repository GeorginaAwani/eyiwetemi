<?php

namespace App\Mcp\Tools;

use App\Actions\Plan\CreateWorldGroup;
use App\Http\Requests\Admin\WorldGroupRequest;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('add_world_group')]
#[Description('Add a group to a work\'s world, such as places, factions, customs or the magic system. Its entries are added with add_world_entry.')]
class AddWorldGroup extends PlanTool
{
    protected function perform(Request $request): Response|ResponseFactory
    {
        $work = $this->work($request);
        $data = $this->validated(WorldGroupRequest::class, $this->sent($request, ['name' => 'name']), $work);
        $group = app(CreateWorldGroup::class)->handle($work, $data);

        return Response::structured([
            'id' => $group->id,
            'name' => $group->name,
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
            'name' => $schema->string()
                ->description('The group\'s name, up to 60 characters.')
                ->required(),
        ];
    }
}
