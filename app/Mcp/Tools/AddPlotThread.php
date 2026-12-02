<?php

namespace App\Mcp\Tools;

use App\Actions\Plan\CreatePlotThread;
use App\Http\Requests\Admin\StorePlotThreadRequest;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('add_plot_thread')]
#[Description('Add a plot thread (a storyline such as the mystery, a romance or a family feud) to a work\'s plan. Its points are added with add_plot_point.')]
class AddPlotThread extends PlanTool
{
    protected function perform(Request $request): Response|ResponseFactory
    {
        $work = $this->work($request);
        $data = $this->validated(StorePlotThreadRequest::class, $this->sent($request, ['name' => 'name']), $work);
        $thread = app(CreatePlotThread::class)->handle($work, $data);

        return Response::structured([
            'id' => $thread->id,
            'name' => $thread->name,
            'colour' => $thread->colour,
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
                ->description('The thread\'s name, up to 60 characters.')
                ->required(),
        ];
    }
}
