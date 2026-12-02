<?php

namespace App\Mcp\Tools;

use App\Actions\Plan\UpdateCharacter as UpdateCharacterAction;
use App\Http\Requests\Admin\UpdateCharacterRequest;
use App\Support\PlanText;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('update_character')]
#[Description('Change a character. Send only the fields to change; null clears typed_as or role. Notes are plain text, with a blank line between paragraphs, and replace the notes already there.')]
class UpdateCharacter extends PlanTool
{
    protected function perform(Request $request): Response|ResponseFactory
    {
        $work = $this->work($request);
        $character = $this->owned($work->characters(), $request, 'character_id', 'character');

        $input = $this->sent($request, [
            'name' => 'name',
            'typedAs' => 'typed_as',
            'aliases' => 'aliases',
            'role' => 'role',
            'notes' => 'notes',
        ]);

        if (array_key_exists('notes', $input)) {
            $input['notes'] = PlanText::htmlFromPlain((string) $input['notes']);
        }

        $data = $this->validated(UpdateCharacterRequest::class, $input, $work, ['notes' => 'notes']);
        $updated = app(UpdateCharacterAction::class)->handle($character, $data);

        return Response::structured([
            'id' => $updated->id,
            'name' => $updated->name,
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
            'character_id' => $schema->integer()
                ->description('The character\'s id, from read_plan.')
                ->required(),
            'name' => $schema->string()
                ->description('Her name.'),
            'typed_as' => $schema->string()
                ->nullable()
                ->description('The spelling the text uses. Null clears it.'),
            'aliases' => $schema->array()
                ->items($schema->string())
                ->nullable()
                ->description('Other names she goes by. Replaces the list; an empty list clears it.'),
            'role' => $schema->string()
                ->nullable()
                ->description('Her part in the story, in a few words. Null clears it.'),
            'notes' => $schema->string()
                ->nullable()
                ->description('Plain text notes about her. Blank lines start a new paragraph. Replaces the notes already there.'),
        ];
    }
}
