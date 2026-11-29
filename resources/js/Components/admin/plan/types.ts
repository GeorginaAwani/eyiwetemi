export type Plan = {
    sections: string[];
    chars: { id: number; name: string; typedAs: string; aliases: string[]; role: string; notes: string; links: { id: number; to: number; label: string }[]; pov: number[]; in: number[] }[];
    groups: { id: number; name: string; entries: { id: number; name: string; typedAs: string; description: string; notes: string; in: number[] }[] }[];
    threads: { id: number; name: string; colour: number }[];
    points: { id: number; thread: number; item: number | null; text: string }[];
    research: { id: number; kind: 'link' | 'img' | 'note' | 'file'; title: string; url: string; note: string; src: string | null; size: number | null; ties: string[] }[];
    notes: string;
    chapters: { id: number; number: number; title: string; part: string | null; partNumber: number | null; written: boolean }[];
};

export type Char = Plan['chars'][number];

export type Entry = Plan['groups'][number]['entries'][number];

export type Res = Plan['research'][number];

export type Api = (method: 'POST' | 'PATCH' | 'DELETE', path: string, body?: Record<string, unknown>) => Promise<Plan | null>;

export type Go = (s: string, e?: number | null) => void;
