<?php

use App\Http\Middleware\EnsureAuthor;
use App\Mcp\Servers\PlanServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;

/*
| The author's plans for Claude: the OAuth discovery and sign-up routes the web connector uses, then the plan server
| itself. A Passport access token (from the connector's consent, or eyiwetemi:mcp-token), the author only, and a rate
| limit. The tools refuse anyone else too.
*/

Route::middleware('throttle:30,1')->group(function () {
    Mcp::oauthRoutes();
});

Mcp::web('/mcp', PlanServer::class)
    ->middleware(['throttle:120,1', 'auth:api', EnsureAuthor::class]);
