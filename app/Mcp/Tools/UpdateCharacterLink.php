<?php

namespace App\Mcp\Tools;

use App\Actions\Plan\UpdateCharacterLink as UpdateCharacterLinkAction;
use App\Http\Requests\Admin\UpdateCharacterLinkRequest;
use App\Models\CharacterLink;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('update_character_link')]
#[Description('Change the label of a link between two characters. The change goes both ways. Send null to clear the label.')]
class UpdateCharacterLink extends PlanTool
{
    protected function perform(Request $request): Response|ResponseFactory
    {
        $work = $this->work($request);
        $link = $this->owned(
            CharacterLink::query()->whereHas('character', fn (Builder $character) => $character->where('work_id', $work->id)),
            $request,
            'link_id',
            'link',
        );

        if (! array_key_exists('label', $request->all())) {
            throw ValidationException::withMessages(['label' => 'Send a label, or null to clear it.']);
        }

        $data = $this->validated(UpdateCharacterLinkRequest::class, ['label' => $request->get('label')], $work);
        $updated = app(UpdateCharacterLinkAction::class)->handle($link, $data);

        return Response::structured([
            'id' => $updated->id,
            'label' => $updated->label,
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
            'link_id' => $schema->integer()
                ->description('The link\'s id, from read_plan (under the character\'s links).')
                ->required(),
            'label' => $schema->string()
                ->nullable()
                ->description('The new label. Null clears it.')
                ->required(),
        ];
    }
}
