<?php

namespace App\Mcp\Tools;

use App\Actions\Plan\CreateCharacterLink;
use App\Http\Requests\Admin\StoreCharacterLinkRequest;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('link_characters')]
#[Description('Link two characters in a work, such as sister, rival or mentor. The link works both ways with the same label. A pair that is already linked is left as it is.')]
class LinkCharacters extends PlanTool
{
    protected function perform(Request $request): Response|ResponseFactory
    {
        $work = $this->work($request);
        $data = $this->validated(
            StoreCharacterLinkRequest::class,
            $this->sent($request, ['character' => 'character_id', 'to' => 'other_character_id', 'label' => 'label']),
            $work,
            ['character' => 'character_id', 'to' => 'other_character_id'],
        );
        $link = app(CreateCharacterLink::class)->handle($data);

        return Response::structured([
            'id' => $link->id,
            'character_id' => $link->character_id,
            'other_character_id' => $link->other_character_id,
            'label' => $link->label,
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
                ->description('One of the two characters, by id.')
                ->required(),
            'other_character_id' => $schema->integer()
                ->description('The other character, by id. Must be a different character in this work.')
                ->required(),
            'label' => $schema->string()
                ->nullable()
                ->description('What the link is, in a few words, such as "sister".'),
        ];
    }
}
