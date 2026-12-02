<?php

namespace App\Providers;

use App\Http\Controllers\Auth\ApproveMcpAuthorization;
use App\Models\Character;
use App\Models\Comment;
use App\Models\Media;
use App\Models\Note;
use App\Models\Notice;
use App\Models\PlotThread;
use App\Models\Series;
use App\Models\SitePage;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Work;
use App\Models\WorkItem;
use App\Models\WorldEntry;
use App\Support\ReviewerInvites;
use App\Support\ShareMeta;
use App\Support\SiteCache;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;
use Inertia\Inertia;
use Laravel\Passport\Http\Controllers\ApproveAuthorizationController;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        /* Passport's approve step is the author's alone: anyone else is refused before a code (and so a token) is issued */
        $this->app->bind(ApproveAuthorizationController::class, ApproveMcpAuthorization::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        /* the reading site's page shell carries the link preview: the work's own, or the site's */
        View::composer('app', fn (ViewInstance $view) => $view->with('shareMeta', ShareMeta::for(request())));

        /* the site's shared pieces (settings, the notice, the Library's counts, her photo, the catalogue) are kept until one of these is saved or deleted */
        foreach ([SiteSetting::class, Notice::class, Work::class, Series::class, Media::class] as $model) {
            $model::saved(fn () => SiteCache::forget());
            $model::deleted(fn () => SiteCache::forget());
        }

        /* a chapter or piece changes the Library and the feeds only when what they show changes: a draft's autosave doesn't */
        WorkItem::saved(function (WorkItem $item): void {
            if ($item->wasRecentlyCreated || $item->wasChanged(SiteCache::ITEM_FIELDS)) {
                SiteCache::forget();
            }
        });
        WorkItem::deleted(fn () => SiteCache::forget());

        /* a note changes the feeds only when its published state or text changes */
        Note::saved(function (Note $note): void {
            if ($note->wasRecentlyCreated || $note->wasChanged(SiteCache::NOTE_FIELDS)) {
                SiteCache::forget();
            }
        });
        Note::deleted(fn () => SiteCache::forget());

        /* her photo is the About page's live portrait, so only a change to what readers see forgets it, not a draft's autosave */
        SitePage::saved(function (SitePage $page): void {
            if ($page->wasRecentlyCreated || $page->wasChanged('live')) {
                SiteCache::forget();
            }
        });
        SitePage::deleted(fn () => SiteCache::forget());

        /* a guest who opened a reviewer invite and then signed in or made an account is a reviewer now */
        Event::listen(Login::class, function (Login $login): void {
            if ($login->user instanceof User) {
                ReviewerInvites::acceptFromSession($login->user, request());
            }
        });

        /* the connector's consent screen is the admin's page shell, with the author's name only when she is the one asking */
        Passport::authorizationView(fn (array $parameters) => Inertia::render('Admin/ConnectClaude', [
            'isAuthor' => $parameters['user'] instanceof User && $parameters['user']->isAuthor(),
            'state' => (string) $parameters['request']->input('state', ''),
            'clientId' => (string) $parameters['client']->getKey(),
            'authToken' => $parameters['authToken'],
            'csrfToken' => csrf_token(),
            'approveUrl' => route('passport.authorizations.approve'),
            'denyUrl' => route('passport.authorizations.deny'),
            'homeUrl' => route('home'),
            'siteUrl' => rtrim((string) config('app.url'), '/').'/',
        ])->rootView('admin'));

        Model::shouldBeStrict(! $this->app->isProduction());

        Relation::enforceMorphMap([
            'work' => Work::class,
            'work_item' => WorkItem::class,
            'series' => Series::class,
            'note' => Note::class,
            'comment' => Comment::class,
            'site_page' => SitePage::class,
            'character' => Character::class,
            'world_entry' => WorldEntry::class,
            'plot_thread' => PlotThread::class,
            'user' => User::class,
        ]);
    }
}
