import { CoverData } from '../../../types/works';

export type Reply = { id: number; who: string; seed: string; me: boolean; at: string; text: string; wait?: boolean };

export type RComment = { id: number; who: string; seed: string; at: string; text: string; likes: number; liked: boolean; hidden: boolean; new: boolean; replies: Reply[] };

export type GroupWork = { slug: string; title: string; cover: CoverData };

export type RGroup = { key: string; item: number; work: GroupWork; title: string; sub: string; new: number; open: string; comments: RComment[]; earlier: number };

export type VNote = {
    id: number;
    who: string;
    seed: string;
    at: string;
    kind: 'line' | 'edit' | 'comment' | 'book';
    scope: string | null;
    pre: string;
    quote: string;
    post: string;
    del: string;
    ins: string;
    text: string;
    status: 'open' | 'accepted' | 'rejected' | 'resolved';
    new: boolean;
    replies: Reply[];
};

export type VGroup = { key: string; item: number | null; work: GroupWork; title: string; sub: string; new: number; open: string; notes: VNote[] };

type WorkOpt = { slug: string; title: string; new: number };

export type Tab = 'r' | 'v';

export type Props = {
    tab: Tab;
    w: string | null;
    who: string | null;
    counts: { r: number; v: number };
    works: { r: WorkOpt[]; v: WorkOpt[] };
    mail: { r: boolean; v: boolean };
    me: { name: string; photo: string | null };
};

export type Readers = { groups: RGroup[]; total: number; more: boolean; hits: number | null; page: number };

export type Reviewers = { open: VGroup[]; done: VGroup[]; hits: number | null };
