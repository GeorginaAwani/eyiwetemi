<?php

namespace App\Mcp\Tools;

use App\Actions\Plan\UpdateWorldEntry as UpdateWorldEntryAction;
use App\Http\Requests\Admin\UpdateWorldEntryRequest;
use App\Models\WorldEntry;
use App\Support\PlanText;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('update_world_entry')]
#[Description('Change a world entry. Send only the fields to change; null clears typed_as, description or notes. group_id moves it to another group in this work. Notes are plain text, with a blank line between paragraphs, and replace the notes already there.')]
class UpdateWorldEntry extends PlanTool
{
    protected function perform(Request $request): Response|ResponseFactory
    {
        $work = $this->work($request);
        $entry = $this->owned(
            WorldEntry::query()->whereIn('world_group_id', $work->worldGroups()->select('id')),
            $request,
            'entry_id',
            'world entry',
        );

        $input = $this->sent($request, [
            'name' => 'name',
            'typedAs' => 'typed_as',
            'description' => 'description',
            'notes' => 'notes',
            'group' => 'group_id',
        ]);

        if (array_key_exists('notes', $input)) {
            $input['notes'] = PlanText::htmlFromPlain((string) $input['notes']);
        }

        $data = $this->validated(UpdateWorldEntryRequest::class, $input, $work, ['notes' => 'notes', 'group' => 'group_id']);
        $updated = app(UpdateWorldEntryAction::class)->handle($entry, $data);

        return Response::structured([
            'id' => $updated->id,
            'name' => $updated->name,
            'group_id' => $updated->world_group_id,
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
            'entry_id' => $schema->integer()
                ->description('The entry\'s id, from read_plan.')
                ->required(),
            'name' => $schema->string()
                ->description('The entry\'s name.'),
            'typed_as' => $schema->string()
                ->nullable()
                ->description('The spelling the text uses. Null clears it.'),
            'description' => $schema->string()
                ->nullable()
                ->description('One line about it, up to 255 characters.'),
            'notes' => $schema->string()
                ->nullable()
                ->description('Plain text notes. Blank lines start a new paragraph. Replaces the notes already there.'),
            'group_id' => $schema->integer()
                ->description('Move it into this world group (in this work).'),
        ];
    }
}
