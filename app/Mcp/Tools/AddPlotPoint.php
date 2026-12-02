<?php

namespace App\Mcp\Tools;

use App\Actions\Plan\CreatePlotPoint;
use App\Http\Requests\Admin\StorePlotPointRequest;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('add_plot_point')]
#[Description('Add a point to a plot thread: something that happens on it. chapter_id ties it to the chapter where it happens (ids from read_plan). Leave it out for none.')]
class AddPlotPoint extends PlanTool
{
    protected function perform(Request $request): Response|ResponseFactory
    {
        $work = $this->work($request);
        $data = $this->validated(
            StorePlotPointRequest::class,
            $this->sent($request, ['thread' => 'thread_id', 'item' => 'chapter_id', 'text' => 'text']),
            $work,
            ['thread' => 'thread_id', 'item' => 'chapter_id'],
        );
        $point = app(CreatePlotPoint::class)->handle($work, $data);

        return Response::structured([
            'id' => $point->id,
            'thread_id' => $point->plot_thread_id,
            'chapter_id' => $point->work_item_id,
            'text' => $point->text,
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
            'thread_id' => $schema->integer()
                ->description('The plot thread it sits on, by id from read_plan.')
                ->required(),
            'chapter_id' => $schema->integer()
                ->description('The chapter it happens in, by id from read_plan.'),
            'text' => $schema->string()
                ->description('What happens, up to 500 characters.')
                ->required(),
        ];
    }
}
