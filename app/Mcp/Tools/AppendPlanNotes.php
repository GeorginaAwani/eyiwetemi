<?php

namespace App\Mcp\Tools;

use App\Actions\Plan\AppendPlanNotes as AppendPlanNotesAction;
use App\Http\Requests\Admin\UpdatePlanNotesRequest;
use App\Support\PlanText;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('append_plan_notes')]
#[Description('Add paragraphs to the end of a work\'s plan notes, keeping what is already there. Plain text, with a blank line between paragraphs.')]
class AppendPlanNotes extends PlanTool
{
    protected function perform(Request $request): Response|ResponseFactory
    {
        $work = $this->work($request);
        $html = PlanText::htmlFromPlain((string) $request->get('notes'));

        if ($html === '') {
            throw ValidationException::withMessages(['notes' => 'Send the text to add.']);
        }

        $data = $this->validated(UpdatePlanNotesRequest::class, ['html' => $html], $work, ['html' => 'notes']);

        if (mb_strlen(PlanText::clean(PlanText::storedHtml($work->plan_notes).$data['html'])) > PlanText::MAX_NOTES) {
            throw ValidationException::withMessages(['notes' => 'The plan\'s notes would go over 20,000 characters with this. Add less, or trim what is there.']);
        }

        app(AppendPlanNotesAction::class)->handle($work, $data['html']);

        return Response::structured([
            'slug' => $work->slug,
            'notes_appended' => true,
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
                ->description('The paragraphs to add, as plain text. Blank lines start a new paragraph.')
                ->required(),
        ];
    }
}
