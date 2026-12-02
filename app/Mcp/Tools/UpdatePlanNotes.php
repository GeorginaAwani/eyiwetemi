<?php

namespace App\Mcp\Tools;

use App\Actions\Plan\ReplacePlanNotes;
use App\Http\Requests\Admin\UpdatePlanNotesRequest;
use App\Support\PlanText;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('update_plan_notes')]
#[Description('Replace the notes for a work\'s whole plan (its premise, themes, structure and so on). Plain text, with a blank line between paragraphs. Use append_plan_notes to add to the notes instead.')]
class UpdatePlanNotes extends PlanTool
{
    protected function perform(Request $request): Response|ResponseFactory
    {
        $work = $this->work($request);
        $data = $this->validated(
            UpdatePlanNotesRequest::class,
            ['html' => PlanText::htmlFromPlain((string) $request->get('notes'))],
            $work,
            ['html' => 'notes'],
        );
        app(ReplacePlanNotes::class)->handle($work, $data['html']);

        return Response::structured([
            'slug' => $work->slug,
            'notes_saved' => true,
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
            'notes' => $schema->string()
                ->description('The whole notes, as plain text. Blank lines start a new paragraph. An empty string clears them.')
                ->required(),
        ];
    }
}
