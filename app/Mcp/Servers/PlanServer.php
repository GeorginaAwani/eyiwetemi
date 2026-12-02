<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\AddCharacter;
use App\Mcp\Tools\AddPlotPoint;
use App\Mcp\Tools\AddPlotThread;
use App\Mcp\Tools\AddResearch;
use App\Mcp\Tools\AddWorldEntry;
use App\Mcp\Tools\AddWorldGroup;
use App\Mcp\Tools\AppendPlanNotes;
use App\Mcp\Tools\CreateWork;
use App\Mcp\Tools\LinkCharacters;
use App\Mcp\Tools\ListWorks;
use App\Mcp\Tools\ReadPlan;
use App\Mcp\Tools\UpdateCharacter;
use App\Mcp\Tools\UpdateCharacterLink;
use App\Mcp\Tools\UpdatePlanNotes;
use App\Mcp\Tools\UpdatePlotPoint;
use App\Mcp\Tools\UpdateResearch;
use App\Mcp\Tools\UpdateWorldEntry;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

/**
 * The author's book plans, for Claude to read and write while helping her plan a book. There are no delete tools: removing
 * anything is left to the author, in the app.
 */
#[Name('Eyiwetemi Plans')]
#[Version('1.0.0')]
#[Instructions('The author\'s book plans: each work\'s characters and links, world groups and entries, plot threads and points, research, and notes. Start with list_works, then read_plan before changing anything, because the edit tools take the ids read_plan gives. Notes are plain text with a blank line between paragraphs. Nothing can be deleted through these tools.')]
class PlanServer extends Server
{
    protected array $tools = [
        ListWorks::class,
        ReadPlan::class,
        CreateWork::class,
        AddCharacter::class,
        UpdateCharacter::class,
        LinkCharacters::class,
        UpdateCharacterLink::class,
        AddWorldGroup::class,
        AddWorldEntry::class,
        UpdateWorldEntry::class,
        AddPlotThread::class,
        AddPlotPoint::class,
        UpdatePlotPoint::class,
        AddResearch::class,
        UpdateResearch::class,
        UpdatePlanNotes::class,
        AppendPlanNotes::class,
    ];
}
