<?php

namespace App\Support;

/**
 * The admin desk's data: the draft to go back to, the reader comments and reviewer marks waiting, the week's reads
 * and words, what is scheduled, the notes in hand, and the site items that need a look. Every time is West Africa Time.
 *
 * @phpstan-type Cover array{src: string|null, color: string, dark: bool}
 */
class DeskPage
{
    /**
     * Everything the desk page draws, in the order it shows it.
     *
     * @return array{
     *     lead: array{href: string, cover: Cover, kick: string, title: string, meta: string}|null,
     *     comments: array{count: int, rows: list<array{href: string, who: string, on: string, ago: string, text: string}>},
     *     reviewers: array{count: int, rows: list<array{href: string, who: string, ago: string, text: string}>},
     *     week: array{reads: int, before: int, spark: list<int>, top: array{href: string, title: string, cover: Cover, reads: int}|null, words: int, subscribers: int, newSubscribers: int},
     *     scheduled: array{count: int, rows: list<array{href: string, label: string, at: string}>},
     *     notes: array{rows: list<array{href: string, text: string, meta: string, scheduled: bool}>, hearts: int},
     *     site: list<array{kind: string, before: string, bold: string|null, after: string, href: string, action: string}>,
     * }
     */
    public static function props(): array
    {
        return [
            'lead' => DeskWriting::lead(),
            'comments' => DeskComments::comments(),
            'reviewers' => DeskComments::reviewers(),
            'week' => DeskWeek::week(),
            'scheduled' => DeskWriting::scheduled(),
            'notes' => DeskNotes::notes(),
            'site' => DeskSite::site(),
        ];
    }
}
