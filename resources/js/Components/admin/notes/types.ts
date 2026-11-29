import { Json } from './editor';
import { WorkSummary } from '../../../types/admin';

/* ------------------------------------------------------------------ data */
export type NoteRow = {
    id: number;
    state: 'draft' | 'sch' | 'live';
    changed: boolean;
    day: string | null;
    at: string | null;
    edited: string;
    justNow: boolean;
    body: Json;
    text: string;
    work: string | null;
    photo: { id: number; src: string } | null;
    quiet: boolean;
    likes: number;
    newLikes: number;
};

export type WorkRow = Pick<WorkSummary, 'slug' | 'title' | 'kind'> & { public: boolean; followers: number };

/* ------------------------------------------------------------------ the page */
export type Pop = { kind: 'aw' | 'sch' | 'del' | 'off'; id: number; btn: HTMLElement; what?: string };
