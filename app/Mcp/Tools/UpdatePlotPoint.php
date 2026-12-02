<?php

namespace App\Mcp\Tools;

use App\Actions\Plan\UpdatePlotPoint as UpdatePlotPointAction;
use App\Http\Requests\Admin\UpdatePlotPointRequest;
use App\Models\PlotPoint;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('update_plot_point')]
#[Description('Change a plot point: its text, the thread it sits on, or its chapter (null for none). Send only the fields to change.')]
class UpdatePlotPoint extends PlanTool
{
    protected function perform(Request $request): Response|ResponseFactory
    {
        $work = $this->work($request);
        $point = $this->owned(
            PlotPoint::query()->whereIn('plot_thread_id', $work->plotThreads()->select('id')),
            $request,
            'point_id',
            'plot point',
        );

        $data = $this->validated(
            UpdatePlotPointRequest::class,
            $this->sent($request, ['thread' => 'thread_id', 'item' => 'chapter_id', 'text' => 'text']),
            $work,
            ['thread' => 'thread_id', 'item' => 'chapter_id'],
        );
        $updated = app(UpdatePlotPointAction::class)->handle($point, $data);

        return Response::structured([
            'id' => $updated->id,
            'thread_id' => $updated->plot_thread_id,
            'chapter_id' => $updated->work_item_id,
            'text' => $updated->text,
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
            'point_id' => $schema->integer()
                ->description('The plot point\'s id, from read_plan.')
                ->required(),
            'thread_id' => $schema->integer()
                ->description('Move it to this plot thread (in this work).'),
            'chapter_id' => $schema->integer()
                ->nullable()
                ->description('The chapter it happens in. Null removes the chapter.'),
            'text' => $schema->string()
                ->description('What happens, up to 500 characters.'),
        ];
    }
}
