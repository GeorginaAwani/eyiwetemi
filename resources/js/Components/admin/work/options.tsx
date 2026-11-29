import { ReactNode } from 'react';
import { Reviewer } from './types';

/** Suggested genres, as in the prototype; her own become suggestions once used. */
export const GENRES = ['Literary fiction', 'Historical fiction', 'Romance', 'Fantasy', 'Coming of age', 'Mystery', 'Thriller', 'Science fiction', 'Horror'];

export const STATUSES: [string, string][] = [
    ['in_progress', 'In progress'],
    ['finished', 'Finished'],
    ['coming_soon', 'Coming soon'],
];

export const STYLES = ['chapter_word', 'chapter_word_lower', 'chapter_number', 'chapter_roman', 'word', 'number'];

export const PART_WORDS = ['Part', 'Book', 'Volume', 'Act'];

export const BREAKS: [string, string, ReactNode][] = [
    [
        'line_dot',
        'Line and dot',
        <span className="sbp">
            <i />
            <b />
            <i />
        </span>,
    ],
    ['asterisks', 'Three asterisks', <>*&nbsp; *&nbsp; *</>],
    ['asterism', 'Asterism', <>⁂</>],
    [
        'short_line',
        'A short line',
        <span className="sbp">
            <i />
        </span>,
    ],
    ['space', 'Space only', <small>Space</small>],
];

export const VIS: ['private' | 'reviewers' | 'public', string, string, string][] = [
    ['private', 'lock', 'Private', 'Only you'],
    ['reviewers', 'people', 'Reviewers', 'Only your reviewers'],
    ['public', 'globe', 'Public', 'Everyone, published chapters only'],
];

export const cap = (s: string) => s.charAt(0).toUpperCase() + s.slice(1);

/** The names of people losing access, as a sentence: "Adaeze, Ruth and Chioma". */
export const names = (list: Reviewer[]) => {
    const first = list.map((r) => r.name.split(' ')[0]);

    return first.length > 1 ? first.slice(0, -1).join(', ') + ' and ' + first[first.length - 1] : first[0];
};
