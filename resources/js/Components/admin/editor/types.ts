import { Kind } from './plugins';

export type Work = {
    slug: string;
    title: string;
    untitled?: boolean;
    kind: Kind;
    multi: boolean;
    collection: boolean;
    href: string;
    headingStyle: string;
    showChapterTitles: boolean;
    partWord: string;
    partStyle: string;
    showPartNumbers: boolean;
    sceneBreak: string;
};

export type Soundtrack = { url: string; label: string } | null;

export type Quote = { q: string; by: string } | null;

export type Item = {
    id: number;
    type: 'chapter' | 'part' | 'piece';
    number: number;
    title: string;
    description: string;
    body: Record<string, unknown>;
    status: string;
    pov: number | null;
    soundtrack: Soundtrack;
    quote: Quote;
};

export type Draft = { revision: number; device: string | null; savedAt: string | null };

export type Other = { body: Record<string, unknown>; words: number; savedAt: string | null; device: string | null };

export type SaveState = 'saving' | 'saved' | 'bad' | 'off';
