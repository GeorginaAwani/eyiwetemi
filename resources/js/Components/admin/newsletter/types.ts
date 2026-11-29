import { CoverData } from '../../../types/works';

/* ------------------------------------------------------------------ data */
export type Kind = 'novels' | 'stories' | 'poems' | 'essays' | 'notes';

export type Item = { key: string; kind: Kind; title: string; where: string; text: string; when: string; scheduled: boolean; cover: CoverData | null; out: boolean };

export type Next = { id: number; at: string; moved: boolean; held: boolean; after: string; lines: string; readers: number; items: Item[] };

export type Sent = { id: number; day: string; status: 'sent' | 'held' | 'skipped'; what: string; sent: number; bounced: number; stopped: number };

export type Subs = { total: number; newThisWeek: number; stoppedThisWeek: number; growth: number[]; kinds: Record<Kind, number>; unconfirmed: number };

export type SubRow = { id: number; email: string; kinds: string; joined: string };
