<?php

namespace App\Http\Controllers;

use App\Http\Requests\OlderNotesRequest;
use App\Support\NotesPage;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;

class NoteController extends Controller
{
    /**
     * Notes, newest first, by month.
     */
    public function index(): Response
    {
        return Inertia::render('Notes', (new NotesPage)->toArray());
    }

    /**
     * Older notes: the next batch after the last note on the page.
     */
    public function older(OlderNotesRequest $request): JsonResponse
    {
        $data = $request->validated();

        return response()->json((new NotesPage)->after((int) $data['after']));
    }
}
