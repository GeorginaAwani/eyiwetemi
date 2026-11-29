<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckUsernameRequest;
use App\Support\Usernames;
use Illuminate\Http\JsonResponse;

/**
 * The live check beside the Username field: free, taken (with close ones that are free), or not allowed.
 */
class UsernameController extends Controller
{
    public function __invoke(CheckUsernameRequest $request): JsonResponse
    {
        return response()->json(Usernames::check($request->string('u')->toString(), $request->string('name')->toString(), $request->user()));
    }
}
