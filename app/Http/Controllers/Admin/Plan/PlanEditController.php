<?php

namespace App\Http\Controllers\Admin\Plan;

use App\Http\Controllers\Controller;
use App\Models\Character;
use App\Models\ResearchTie;
use App\Models\Work;
use App\Support\PlanPage;
use Illuminate\Http\JsonResponse;

/**
 * The Plan tab's edits share what they answer with and how they clean text: every change answers with the whole plan, and
 * notes keep only the plan's own tags.
 */
abstract class PlanEditController extends Controller
{
    /** The only tags a plan's notes keep; every attribute goes. */
    private const ALLOWED_TAGS = ['p', 'br', 'b', 'strong', 'i', 'em', 'ul', 'li'];

    /** Longest notes text kept. */
    public const MAX_HTML = 20000;

    protected function plan(Work $work, int $status = 200): JsonResponse
    {
        return response()->json(['plan' => PlanPage::props($work)], $status);
    }

    /**
     * Plain text or null: blank means nothing.
     */
    protected function nullable(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    /**
     * Notes html, cleaned: only the plan's own tags, with no attributes. Scripts and styles go with their contents,
     * comments go, and text is kept as text (a stray '<' is escaped, never read as a tag).
     */
    protected function html(?string $html): string
    {
        $html = (string) preg_replace('#<(script|style)\b.*?(?:</\1\s*>|\z)#is', '', (string) $html);
        $html = (string) preg_replace('/<!--.*?(?:-->|\z)/s', '', $html);

        $clean = '';

        foreach (preg_split('/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [] as $token) {
            if (preg_match('#^<(/?)([a-zA-Z][a-zA-Z0-9]*)(?=[\s/>])[^>]*>$#', $token, $match) === 1) {
                if (in_array(strtolower($match[2]), self::ALLOWED_TAGS, true)) {
                    $clean .= '<'.$match[1].strtolower($match[2]).'>';
                }

                continue;
            }

            $clean .= htmlspecialchars(html_entity_decode($token, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_QUOTES, 'UTF-8');
        }

        if (mb_strlen($clean) > self::MAX_HTML) {
            $clean = (string) preg_replace('/<[^>]*$/', '', mb_substr($clean, 0, self::MAX_HTML));
        }

        return $clean;
    }

    /**
     * Ties that point at a character, entry or thread that is being deleted.
     */
    protected function forgetTies(string $prefix, int $id): void
    {
        ResearchTie::query()
            ->where('tieable_type', PlanPage::tieTypes()[$prefix])
            ->where('tieable_id', $id)
            ->delete();
    }
}
