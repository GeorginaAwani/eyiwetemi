<?php

use App\Http\Middleware\EnsureAuthor;
use App\Mcp\Servers\PlanServer;
use Laravel\Mcp\Facades\Mcp;

/*
| The author's plans for Claude (Claude Code and, from the next change, the web connector). A bearer token, the author
| only, and a rate limit; the tools themselves refuse anything else.
*/

Mcp::web('/mcp', PlanServer::class)
    ->middleware(['throttle:120,1', 'auth:sanctum', EnsureAuthor::class]);
