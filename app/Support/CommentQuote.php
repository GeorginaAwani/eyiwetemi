<?php

namespace App\Support;

use App\Enums\CommentKind;
use App\Enums\CommentStatus;
use App\Models\Comment;

/**
 * The quote a note sits on: its words in the text of their chapter or piece, with the sentence around them.
 */
class CommentQuote
{
    /**
     * The quote a mark sits on, with the rest of its sentence before and after it. A mark whose text is gone shows only the quote.
     *
     * @param  array<string, mixed>|null  $doc
     * @return array{pre: string, quote: string, post: string}
     */
    public static function context(Comment $note, ?array $doc): array
    {
        $anchor = $note->anchor ?? [];
        $quote = (string) ($anchor['quote'] ?? '');

        /* an accepted edit is quoted as the line now reads */
        if ($note->kind === CommentKind::Edit && $note->status === CommentStatus::Accepted && isset($note->suggestion['inserted'])) {
            $quote = (string) $note->suggestion['inserted'];
        }

        $bare = ['pre' => '', 'quote' => $quote, 'post' => ''];
        $block = $doc === null ? null : self::block($doc, (string) ($anchor['block_id'] ?? ''));

        if ($quote === '' || $block === null) {
            return $bare;
        }

        $text = Prose::plain($block);
        $at = ReviewEdit::locate($text, $quote, (int) ($anchor['start'] ?? 0));

        if ($at === null) {
            return $bare;
        }

        return [
            'pre' => self::sentenceStart(mb_substr($text, 0, $at)),
            'quote' => $quote,
            'post' => self::sentenceEnd(mb_substr($text, $at + mb_strlen($quote))),
        ];
    }

    /**
     * @param  array<string, mixed>  $doc
     * @return array<string, mixed>|null
     */
    private static function block(array $doc, string $blockId): ?array
    {
        if ($blockId === '') {
            return null;
        }

        foreach ($doc['content'] ?? [] as $block) {
            if ((string) ($block['attrs']['id'] ?? '') === $blockId) {
                return $block;
            }
        }

        return null;
    }

    /**
     * The text before a quote from the sentence's start: after the last full stop, question or exclamation mark before it.
     */
    private static function sentenceStart(string $before): string
    {
        if (preg_match('/^.*[.!?]/su', $before, $match) === 1) {
            return ltrim(mb_substr($before, mb_strlen($match[0])));
        }

        return ltrim($before);
    }

    /**
     * The text after a quote up to and including the next full stop, question or exclamation mark, or to the end.
     */
    private static function sentenceEnd(string $after): string
    {
        return preg_match('/^.*?[.!?]/su', $after, $match) === 1 ? $match[0] : $after;
    }
}
