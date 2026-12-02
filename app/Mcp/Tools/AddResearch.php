<?php

namespace App\Mcp\Tools;

use App\Actions\Plan\CreateResearchItem;
use App\Http\Requests\Admin\StoreResearchItemRequest;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('add_research')]
#[Description('Add research to a work: a link (give its address, and a title if you have one, or the page\'s own title is used) or a note. Pictures and PDFs are added by the author in the app.')]
class AddResearch extends PlanTool
{
    protected function perform(Request $request): Response|ResponseFactory
    {
        $work = $this->work($request);
        $kind = (string) $request->get('kind');

        if (! in_array($kind, ['link', 'note'], true)) {
            throw ValidationException::withMessages(['kind' => 'Research is a link or a note. Pictures and PDFs are added in the app.']);
        }

        $data = $this->validated(
            StoreResearchItemRequest::class,
            $this->sent($request, ['kind' => 'kind', 'url' => 'url', 'title' => 'title', 'note' => 'note']),
            $work,
        );
        $item = app(CreateResearchItem::class)->handle($work, $data, $this->author($request));

        return Response::structured([
            'id' => $item->id,
            'kind' => $kind,
            'title' => $item->title,
            'url' => $item->url,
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
            'kind' => $schema->string()
                ->enum(['link', 'note'])
                ->description('link or note.')
                ->required(),
            'url' => $schema->string()
                ->description('The page\'s address (http or https). Needed for a link.'),
            'title' => $schema->string()
                ->description('A title. A link without one takes the page\'s title.'),
            'note' => $schema->string()
                ->description('Plain text: what it is, or what it says. Up to 5000 characters.'),
        ];
    }
}
