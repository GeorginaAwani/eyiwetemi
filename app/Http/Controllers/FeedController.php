<?php

namespace App\Http\Controllers;

use App\Support\Feed;
use App\Support\SiteCache;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class FeedController extends Controller
{
    /**
     * The RSS page: pick a feed and copy its address.
     */
    public function index(): InertiaResponse
    {
        $host = rtrim((string) preg_replace('~^https?://~', '', url('/')), '/');

        return Inertia::render('Rss', [
            'feeds' => [
                ['label' => 'Everything', 'url' => $host.'/feed'],
                ...array_map(fn (string $key, array $feed): array => ['label' => $feed['label'], 'url' => $host.'/feed/'.$key], array_keys(Feed::KINDS), Feed::KINDS),
            ],
        ]);
    }

    /**
     * A feed, as RSS. The rendered feed is kept for ten minutes, and forgotten when a work, a chapter or a note it
     * shows changes (SiteCache::feedKey).
     */
    public function show(?string $kind = null): Response
    {
        $xml = Cache::remember(SiteCache::feedKey($kind), SiteCache::FEED_TTL, fn (): string => $this->render($kind));

        return response($xml)->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    private function render(?string $kind): string
    {
        $feed = new Feed($kind);

        return view('feed', ['title' => $feed->title(), 'link' => url('/'), 'self' => url()->current(), 'entries' => $feed->entries()])->render();
    }
}
