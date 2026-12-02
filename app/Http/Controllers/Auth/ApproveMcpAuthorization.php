<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Laravel\Passport\Http\Controllers\ApproveAuthorizationController;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Passport's approve step for the plan server's connector. Only the author may let an app read and edit the plans, so
 * anyone else is refused here, before Passport issues a code (and so before any token exists).
 */
class ApproveMcpAuthorization extends ApproveAuthorizationController
{
    public function approve(Request $request, ResponseInterface $psrResponse): Response
    {
        abort_unless($request->user()?->isAuthor() === true, 403, 'Only the author can connect Claude.');

        return parent::approve($request, $psrResponse);
    }
}
