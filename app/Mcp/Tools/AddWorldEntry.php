<?php

namespace App\Mcp\Tools;

use App\Actions\Plan\CreateWorldEntry;
use App\Http\Requests\Admin\StoreWorldEntryRequest;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('add_world_entry')]
#[Description('Add an entry (a place, object, custom, faction member and so on) to a world group. Its description and notes are set with update_world_entry.')]
class AddWorldEntry extends PlanTool
{
    protected function perform(Request $request): Response|ResponseFactory
    {
        $work = $this->work($request);
        $data = $this->validated(
            StoreWorldEntryRequest::class,
            $this->sent($request, ['group' => 'group_id', 'name' => 'name']),
            $work,
            ['group' => 'group_id'],
        );
        $entry = app(CreateWorldEntry::class)->handle($data);

        return Response::structured([
            'id' => $entry->id,
            'name' => $entry->name,
            'group_id' => $entry->world_group_id,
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
            'group_id' => $schema->integer()
                ->description('The world group it belongs to, by id from read_plan.')
                ->required(),
            'name' => $schema->string()
                ->description('The entry\'s name.')
                ->required(),
        ];
    }
}
