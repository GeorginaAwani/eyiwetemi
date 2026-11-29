<?php

namespace App\Http\Controllers;

use App\Enums\WorkKind;
use App\Models\SlugHistory;
use App\Models\Work;
use App\Support\ReaderPage;
use App\Support\WorkPage;
use App\Support\WorkPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WorkController extends Controller
{
    /**
     * A novel's or collection's page. An old address (from before a rename) moves to the current one;
     * a work you can't see is simply not found.
     */
    public function show(string $slug): Response|RedirectResponse
    {
        $work = $this->find($slug);

        if ($work instanceof RedirectResponse) {
            return $work;
        }

        /* single stories, poems and essays open straight into the reader */
        if (! in_array($work->kind, [WorkKind::Novel, WorkKind::Collection], true)) {
            $reader = $this->readerAt($work, null);
            abort_unless($reader->isOut($reader->row()['item']), 404);

            return Inertia::render('Reader', $reader->toArray());
        }

        abort_unless(Gate::allows('view', $work), 404);

        return Inertia::render('Work', (new WorkPage($work))->toArray());
    }

    /**
     * A chapter of a novel, or a piece of a collection. One that was taken down says so; one past the free
     * chapters of a book in print goes to where to buy it.
     */
    public function chapter(string $slug, int $number): Response|RedirectResponse
    {
        $work = $this->find($slug);

        if ($work instanceof RedirectResponse) {
            return redirect()->to(parse_url($work->getTargetUrl(), PHP_URL_PATH).'/'.$number, 301);
        }

        $reader = $this->readerAt($work, $number);

        if ($reader->isInPrintOnly($number)) {
            return redirect()->to(WorkPresenter::href($work).'#in-print');
        }

        if (! $reader->isOut($reader->row()['item'])) {
            return Inertia::render('Reader', ['unavailable' => [
                'work' => ['title' => $work->title, 'href' => WorkPresenter::href($work)],
                'label' => 'Chapter '.$number,
            ]]);
        }

        return Inertia::render('Reader', $reader->toArray());
    }

    /**
     * The reader comments under a chapter, or under a single story, poem or essay when there is no number: the
     * same ones the reader page would draw, for the reader to fetch once the page is open. Anywhere the page would
     * not show its text (in print only, taken down, or not visible to you) answers not found.
     */
    public function comments(string $slug, ?int $number = null): JsonResponse|RedirectResponse
    {
        /* only the chapter list the reader numbers from: the comments need nothing else of the work */
        $work = $this->find($slug, ['items' => WorkPresenter::with()['items']]);

        if ($work instanceof RedirectResponse) {
            return redirect()->to(parse_url($work->getTargetUrl(), PHP_URL_PATH).($number === null ? '' : '/'.$number).'/comments', 301);
        }

        $reader = $this->readerAt($work, $number);
        abort_if($number !== null && $reader->isInPrintOnly($number), 404);
        abort_unless($reader->isOut($reader->row()['item']), 404);

        return response()->json($reader->comments($reader->row()['item']));
    }

    /**
     * The reader for a chapter (or, with no number, a single story, poem or essay) this visitor may open. The page and
     * its comments both start here, so they stop at the same places: a work they can't see, the wrong kind of address,
     * a chapter that doesn't exist or was never published.
     */
    private function readerAt(Work $work, ?int $number): ReaderPage
    {
        $isBook = in_array($work->kind, [WorkKind::Novel, WorkKind::Collection], true);
        abort_unless(Gate::allows('view', $work) && $isBook === ($number !== null), 404);

        $reader = new ReaderPage($work, $number);
        $row = $reader->row();
        abort_if($row === null || $row['item']->published_at === null, 404);

        return $reader;
    }

    /**
     * The work at this address, or a redirect when the address is an old one.
     *
     * @param  array<string, mixed>|null  $with  the relations to load; the reader's full set when null
     */
    private function find(string $slug, ?array $with = null): Work|RedirectResponse
    {
        $work = Work::query()->with($with ?? [...WorkPresenter::with(), 'genres'])->firstWhere('slug', $slug);

        if ($work !== null) {
            return $work;
        }

        $moved = SlugHistory::query()->where('sluggable_type', 'work')->where('slug', $slug)->latest('id')->first()?->sluggable;
        /* an old address of a work you can't see is not found either, so its new address stays private */
        abort_if($moved === null || ! Gate::allows('view', $moved), 404);

        return redirect()->to(WorkPresenter::href($moved), 301);
    }
}
