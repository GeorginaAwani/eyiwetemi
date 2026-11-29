import { Kind } from './types';

export const KINDS: [Kind, string][] = [
    ['novels', 'Novels'],
    ['stories', 'Short stories'],
    ['poems', 'Poetry'],
    ['essays', 'Essays'],
    ['notes', 'Notes'],
];

export const WORK_KIND: Record<string, string> = { novel: 'Novel', story: 'Short story', poem: 'Poem', essay: 'Essay', collection: 'Collection' };
