<?php

namespace App\Mcp\Tools;

use App\Actions\Works\CreateWork as CreateWorkAction;
use App\Http\Requests\Admin\StoreWorkRequest;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('create_work')]
#[Description('Start a new work for the author: a novel, short story, poem or essay. It is private and in progress, with one blank chapter (novel) or piece. Titles must be unique. Without a title the work is untitled and is labelled "Untitled #N".')]
class CreateWork extends PlanTool
{
    /** The kinds a work can be started as here (collections are made in the app). */
    private const KINDS = ['novel', 'story', 'poem', 'essay'];

    protected function perform(Request $request): Response|ResponseFactory
    {
        $kind = (string) $request->get('kind');

        if (! in_array($kind, self::KINDS, true)) {
            throw ValidationException::withMessages(['kind' => 'The kind must be novel, story, poem or essay.']);
        }

        $data = $this->validated(StoreWorkRequest::class, $this->sent($request, ['title' => 'title', 'kind' => 'kind']));
        $work = app(CreateWorkAction::class)->handle($data);

        return Response::structured([
            'title' => $work->title,
            'slug' => $work->slug,
            'kind' => $work->kind->value,
            'status' => $work->status->value,
            'visibility' => $work->visibility->value,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()
                ->description('The title, if it has one yet. Leave it out for an untitled work. No other work may have the same title (capitals and spaces aside).'),
            'kind' => $schema->string()
                ->enum(self::KINDS)
                ->description('novel, story, poem or essay.')
                ->required(),
        ];
    }
}
