<?php

namespace App\Mcp\Tools;

use App\Actions\Plan\CreateCharacter;
use App\Http\Requests\Admin\StoreCharacterRequest;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('add_character')]
#[Description('Add a character to a work\'s plan. typed_as is the spelling the text uses for her, if it differs from her name (ASCII is used when it is left out).')]
class AddCharacter extends PlanTool
{
    protected function perform(Request $request): Response|ResponseFactory
    {
        $work = $this->work($request);
        $data = $this->validated(StoreCharacterRequest::class, $this->sent($request, ['name' => 'name', 'typedAs' => 'typed_as']));
        $character = app(CreateCharacter::class)->handle($work, $data);

        return Response::structured([
            'id' => $character->id,
            'name' => $character->name,
            'typed_as' => $character->typed_as,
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
                ->description('Her name.')
                ->required(),
            'typed_as' => $schema->string()
                ->description('The spelling the text uses, when it differs from the name.'),
        ];
    }
}
