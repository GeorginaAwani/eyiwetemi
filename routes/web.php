<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\UsernameController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\CountController;
use App\Http\Controllers\EmailsController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InPrintController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\LikeController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewInviteController;
use App\Http\Controllers\ReviewMarkController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SeriesController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ShareCardController;
use App\Http\Controllers\TermsController;
use App\Http\Controllers\WorkController;
use Illuminate\Support\Facades\Route;

/* the admin first, on its own host, so the reading site's paths never answer there */
Route::domain(config('eyiwetemi.admin_domain'))->name('admin.')->group(base_path('routes/admin.php'));

Route::get('/', HomeController::class)->name('home');
Route::get('/about', AboutController::class)->name('about');
Route::get('/library', [LibraryController::class, 'index'])->name('library');
Route::get('/library-rows', [LibraryController::class, 'rows'])->name('library.rows');
Route::get('/library/{slug}', [WorkController::class, 'show'])->name('works.show');
Route::get('/library/{slug}/{number}', [WorkController::class, 'chapter'])->whereNumber('number')->name('works.chapter');
/* the comments under a chapter or single piece, fetched once its page is open */
Route::get('/library/{slug}/comments', [WorkController::class, 'comments'])->middleware('throttle:60,1')->name('works.comments');
Route::get('/library/{slug}/{number}/comments', [WorkController::class, 'comments'])->whereNumber('number')->middleware('throttle:60,1')->name('works.chapter.comments');
Route::get('/notes', [NoteController::class, 'index'])->name('notes');
Route::get('/notes-older', [NoteController::class, 'older'])->name('notes.older');
Route::get('/in-print', InPrintController::class)->name('in-print');
Route::get('/privacy', PrivacyController::class)->name('privacy');
Route::get('/terms', TermsController::class)->name('terms');
/* the feeds share their own allowance, so a feed reader's polling doesn't use up a visitor's search */
Route::get('/rss', [FeedController::class, 'index'])->middleware('throttle:60,1,feeds')->name('rss');
Route::get('/feed/{kind?}', [FeedController::class, 'show'])->whereIn('kind', ['novels', 'stories', 'poetry', 'essays', 'notes'])->middleware('throttle:60,1,feeds')->name('feed');
Route::get('/series/{slug}', [SeriesController::class, 'show'])->name('series.show');
Route::get('/search', SearchController::class)->middleware('throttle:60,1')->name('search');

/* the notice line's close, and the share cards link previews pick up */
Route::post('/notice/{notice}/closed', [NoticeController::class, 'closed'])->whereNumber('notice')->middleware('throttle:30,1')->name('notice.closed');
Route::get('/share/site.jpg', [ShareCardController::class, 'site'])->name('share.site');
Route::get('/share/{slug}.jpg', [ShareCardController::class, 'work'])->where('slug', '[a-z0-9-]+')->name('share.work');

/* first-party reading counts: daily totals only, answered with nothing */
Route::post('/count', CountController::class)->middleware('throttle:120,1')->name('count');

/* yours: private pages, and likes and follows */
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::get('/settings', [ProfileController::class, 'settings'])->name('settings');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::get('/notifications/older', [NotificationController::class, 'older'])->name('notifications.older');
    Route::get('/notifications/menu', [NotificationController::class, 'menu'])->name('notifications.menu');
    Route::post('/notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->whereUuid('id')->name('notifications.read');
    Route::get('/profile/{which}', [ProfileController::class, 'list'])->whereIn('which', ['following', 'likes', 'comments'])->name('profile.list');

    Route::middleware('throttle:60,1')->group(function () {
        Route::put('/likes/{type}/{id}', [LikeController::class, 'store'])->whereIn('type', ['work', 'work_item', 'note', 'comment'])->whereNumber('id')->name('likes.store');
        Route::delete('/likes/{type}/{id}', [LikeController::class, 'destroy'])->whereIn('type', ['work', 'work_item', 'note', 'comment'])->whereNumber('id')->name('likes.destroy');
        Route::put('/follows/{type}/{id}', [FollowController::class, 'store'])->whereIn('type', ['work', 'series'])->whereNumber('id')->name('follows.store');
        Route::delete('/follows/{type}/{id}', [FollowController::class, 'destroy'])->whereIn('type', ['work', 'series'])->whereNumber('id')->name('follows.destroy');
    });

    Route::post('/comments', [CommentController::class, 'store'])->middleware('throttle:10,1')->name('comments.store');

    /* a reviewer's marks on a draft, and replies to their own marks */
    Route::post('/review/marks', [ReviewMarkController::class, 'store'])->middleware('throttle:20,1')->name('review.marks.store');
    Route::post('/review/marks/{comment}/reply', [ReviewMarkController::class, 'reply'])->whereNumber('comment')->middleware('throttle:20,1')->name('review.marks.reply');
});

/* the link in a reviewer's invite email: opened from an inbox, signed in or not */
Route::get('/review/{token}', [ReviewInviteController::class, 'join'])->where('token', '[A-Za-z0-9]{64}')->middleware('throttle:20,1')->name('review.join');

Route::post('/newsletter', [NewsletterController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('newsletter.subscribe');

Route::middleware('throttle:30,1')->group(function () {
    Route::get('/emails/off', [EmailsController::class, 'off'])->name('emails.off');
    Route::get('/emails/confirm/{token}', [EmailsController::class, 'confirm'])->where('token', '[A-Za-z0-9]{32,64}')->name('emails.confirm');
    Route::get('/emails/{token}', [EmailsController::class, 'show'])->where('token', '[A-Za-z0-9]{32,64}')->name('emails.show');
    Route::put('/emails/{token}', [EmailsController::class, 'update'])->where('token', '[A-Za-z0-9]{32,64}')->name('emails.update');
    Route::delete('/emails/{token}', [EmailsController::class, 'destroy'])->where('token', '[A-Za-z0-9]{32,64}')->name('emails.destroy');
});

Route::get('/username-check', UsernameController::class)->middleware('throttle:60,1')->name('username.check');
Route::get('/reset-password/{token}', PasswordResetLinkController::class)->name('password.reset');

Route::middleware('throttle:10,1')->group(function () {
    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
    Route::post('/auth/google/finish', [GoogleController::class, 'finish'])->name('google.finish');
});

// --- settings (account) ---
Route::middleware(['auth', 'throttle:30,1'])->prefix('settings')->name('settings.')->group(function () {
    Route::patch('/name', [SettingsController::class, 'name'])->name('name');
    Route::patch('/username', [SettingsController::class, 'username'])->name('username');
    Route::post('/email', [SettingsController::class, 'email'])->name('email');
    Route::post('/email/again', [SettingsController::class, 'resendEmail'])->middleware('throttle:3,1,settings-email-again')->name('email.again');
    Route::delete('/email/pending', [SettingsController::class, 'cancelEmail'])->name('email.cancel');
    Route::put('/password', [SettingsController::class, 'password'])->name('password');
    Route::post('/photo', [SettingsController::class, 'photo'])->name('photo');
    Route::put('/notifications', [SettingsController::class, 'notifications'])->name('notifications');
    Route::put('/reading', [SettingsController::class, 'reading'])->name('reading');
    Route::delete('/account', [SettingsController::class, 'destroy'])->name('destroy');
});

// The link in the email is opened from an inbox, so it needs the signature and no sign-in.
Route::get('/settings/email/confirm/{user}', [SettingsController::class, 'confirmEmail'])->middleware('signed')->name('settings.email.confirm');
// --- end settings ---
