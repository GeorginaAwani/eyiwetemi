<?php

namespace App\Http\Controllers;

use App\Support\HomePage;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * The reading room: the hero and its pile, About me, then a section per kind.
     */
    public function __invoke(): Response
    {
        $page = (new HomePage)->toArray();
        $cover = $page['hero']['cover'] ?? null;

        return Inertia::render('Home', $page)->withViewData([
            'heroCover' => $cover,
            'heroCoverSizes' => $cover ? self::heroSizes($cover['width'] ?? null, $cover['height'] ?? null) : null,
        ]);
    }

    /**
     * The width the hero cover is drawn at: its 168 × 252 box, or wider when a wider picture is cropped to fill it.
     * Matches what the page's picture asks for, so the preloaded copy is the one it uses.
     */
    private static function heroSizes(?int $width, ?int $height): string
    {
        $drawn = $width && $height ? max(168, 252 * $width / $height) : 168;

        return (int) ceil($drawn).'px';
    }
}
