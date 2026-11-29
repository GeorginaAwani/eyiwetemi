<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSiteContactRequest;
use App\Support\ContactAdmin;
use Illuminate\Http\JsonResponse;

/**
 * Her address, the footer's line and her handles on the networks she is on.
 */
class SiteContactController extends Controller
{
    public function update(UpdateSiteContactRequest $request): JsonResponse
    {
        $data = $request->validated();

        ContactAdmin::save($data['email'], (string) ($data['line'] ?? ''), $data['links'] ?? []);

        return response()->json(['saved' => true]);
    }
}
