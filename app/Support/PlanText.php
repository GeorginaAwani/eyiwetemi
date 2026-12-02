<?php

namespace App\Support;

/**
 * The Plan's text. Notes are kept as html with the plan's own tags only and no attributes, and never longer than
 * MAX_NOTES characters. The MCP tools take and return notes as plain text: paragraphs split by a blank line, lines
 * inside a paragraph kept as line breaks.
 */
class PlanText
{
    /** Longest notes text kept, in characters. */
    public const MAX_NOTES = 20000;

    /** The only tags a plan's notes keep; every attribute goes. */
    private const ALLOWED_TAGS = ['p', 'br', 'b', 'strong', 'i', 'em', 'ul', 'li'];

    /**
     * Plain text or null: blank means nothing.
     */
    public static function nullable(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    /**
     * Notes html as a plan keeps it: cleaned, and cut to MAX_NOTES characters without leaving a half tag.
     */
    public static function notes(?string $html): string
    {
        $clean = self::clean($html);

        if (mb_strlen($clean) > self::MAX_NOTES) {
            $clean = (string) preg_replace('/<[^>]*$/', '', mb_substr($clean, 0, self::MAX_NOTES));
        }

        return $clean;
    }

    /**
     * Notes html, cleaned: only the plan's own tags, with no attributes. Scripts and styles go with their contents,
     * comments go, and text is kept as text (a stray '<' is escaped, never read as a tag).
     */
    public static function clean(?string $html): string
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

        return $clean;
    }

    /**
     * Notes as they are stored: {"html": ...}. A list of plain paragraphs (the seeded form) reads the same as html.
     */
    public static function storedHtml(mixed $notes): string
    {
        if (is_array($notes) && isset($notes['html']) && is_string($notes['html'])) {
            return $notes['html'];
        }

        if (is_array($notes) && array_is_list($notes)) {
            return implode('', array_map(
                fn (mixed $paragraph): string => '<p>'.htmlspecialchars((string) $paragraph, ENT_QUOTES, 'UTF-8').'</p>',
                $notes,
            ));
        }

        return '';
    }

    /**
     * Plain text as notes html: each paragraph (split by a blank line) becomes a p, its lines are joined by br, and
     * every character is escaped. Blank paragraphs are dropped.
     */
    public static function htmlFromPlain(string $text): string
    {
        $normalised = trim((string) preg_replace('/\R/u', "\n", $text));
        $html = '';

        foreach (preg_split('/\n\s*\n/', $normalised) ?: [] as $paragraph) {
            $lines = array_values(array_filter(
                array_map(fn (string $line): string => trim($line), explode("\n", $paragraph)),
                fn (string $line): bool => $line !== '',
            ));

            if ($lines === []) {
                continue;
            }

            $html .= '<p>'.implode('<br>', array_map(
                fn (string $line): string => htmlspecialchars($line, ENT_QUOTES, 'UTF-8'),
                $lines,
            )).'</p>';
        }

        return $html;
    }

    /**
     * Notes html as plain text, paragraphs separated by a blank line: the reverse of htmlFromPlain, for reading a plan.
     */
    public static function plainFromHtml(string $html): string
    {
        $text = (string) preg_replace(
            ['#<br\s*/?>#i', '#</p>#i', '#</ul>#i', '#<li[^>]*>#i', '#</li>#i'],
            ["\n", "\n\n", "\n\n", '- ', "\n"],
            $html,
        );
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\n{3,}/', "\n\n", $text));
    }
}
