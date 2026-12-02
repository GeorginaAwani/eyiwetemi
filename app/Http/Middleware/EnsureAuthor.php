<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Routes only the author may reach (the plan server): anyone else who has a token gets a 403, with nothing run.
 */
class EnsureAuthor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->isAuthor()) {
            abort(403, 'Only the author can use this.');
        }

        return $next($request);
    }
}
