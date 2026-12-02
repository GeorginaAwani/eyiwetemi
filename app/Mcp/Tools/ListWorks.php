<?php

namespace App\Mcp\Tools;

use App\Models\Work;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_works')]
#[Description('List the author\'s works, with title, slug, kind (novel, story, poem, essay or collection) and status. The slug is what the other plan tools take as "work".')]
#[IsReadOnly]
class ListWorks extends PlanTool
{
    protected function perform(Request $request): Response|ResponseFactory
    {
        $works = Work::query()->orderBy('title')->get();

        return Response::structured([
            'works' => $works->map(fn (Work $work): array => [
                'title' => $work->title,
                'slug' => $work->slug,
                'kind' => $work->kind->value,
                'status' => $work->status->value,
            ])->values()->all(),
        ]);
    }
}
