<?php

namespace App\Http\Controllers;

use App\Http\Requests\LibraryRowsRequest;
use App\Support\LibraryPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LibraryController extends Controller
{
    /**
     * The Library, opened on the tab in the address (?tab=novel), or All.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('Library', (new LibraryPage)->toArray((string) $request->query('tab', 'all')));
    }

    /**
     * Show more: the next rows of a tab after the ones already on the page.
     */
    public function rows(LibraryRowsRequest $request): JsonResponse
    {
        $data = $request->validated();

        return response()->json((new LibraryPage)->more($data['tab'], (int) $data['shown']));
    }
}
