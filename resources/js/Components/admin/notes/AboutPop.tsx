import "../../../../css/admin/notes.css";
import { CSSProperties, useEffect, useRef, useState } from 'react';
import { prefersReducedMotion as RM } from '../../../lib/motion';
import { I } from './icons';
import { NoteRow, WorkRow } from './types';

const KINDS: Record<string, string> = { novel: 'Novel', poem: 'Poem', story: 'Story', essay: 'Essay', collection: 'Collection' };

/* ------------------------------------------------------------------ About a work: a listbox with a find field */
type AboutPopProps = {
    cls: string;
    style: CSSProperties;
    box: React.RefObject<HTMLDivElement>;
    note: NoteRow;
    works: WorkRow[];
    isPub: (s: string | null) => boolean;
    onPick: (slug: string) => void;
};

export function AboutPop({
    cls,
    style,
    box,
    note,
    works,
    isPub,
    onPick,
}: AboutPopProps) {
    const opts: [string, string, string][] = [
        ['', 'No work', ''],
        ...(note.work && !isPub(note.work) ? [[note.work, works.find((w) => w.slug === note.work)?.title ?? '', 'Not public'] as [string, string, string]] : []),
        ...works.filter((w) => w.public).map((w) => [w.slug, w.title, KINDS[w.kind] ?? ''] as [string, string, string]),
    ];
    const [find, setFind] = useState('');
    const vis = opts.filter(([, t], i) => i === 0 || !find.trim() || t.toLowerCase().includes(find.trim().toLowerCase()));
    const [act, setAct] = useState(() => Math.max(0, opts.findIndex(([v]) => v === (note.work ?? ''))));
    const input = useRef<HTMLInputElement>(null);
    const list = useRef<HTMLDivElement>(null);
    const actV = vis[Math.min(act, vis.length - 1)]?.[0];

    useEffect(() => {
        window.setTimeout(() => input.current?.focus(), RM() ? 0 : 60);
    }, []);
    useEffect(() => {
        (list.current?.querySelector('.act') as HTMLElement | null)?.scrollIntoView({ block: 'nearest' });
    }, [act, find]);

    return (
        <div className={`${cls} nt-lbp`} role="dialog" aria-label="About a work" ref={box} style={style}>
            <label className="k-search nt-lbq">
                {I.search}
                <input
                    ref={input}
                    placeholder="Find a work"
                    aria-label="Find a work"
                    role="combobox"
                    aria-controls="ntAL"
                    aria-expanded="true"
                    autoComplete="off"
                    aria-activedescendant={`ntAo${opts.findIndex(([v]) => v === actV)}`}
                    value={find}
                    onChange={(e) => {
                        setFind(e.target.value);
                        setAct(e.target.value.trim() ? 1 : 0);
                    }}
                    onKeyDown={(e) => {
                        if (e.key === 'ArrowDown') {
                            e.preventDefault();
                            setAct((a) => Math.min(vis.length - 1, a + 1));
                        } else if (e.key === 'ArrowUp') {
                            e.preventDefault();
                            setAct((a) => Math.max(0, a - 1));
                        } else if (e.key === 'Enter') {
                            e.preventDefault();
                            if (actV !== undefined) {
                                onPick(actV);
                            }
                        }
                    }}
                />
            </label>
            <div className="nt-lbl" role="listbox" id="ntAL" ref={list}>
                {opts.map(([v, t, k], i) => {
                    const shown = vis.some((o) => o[0] === v);
                    const np = !!v && !isPub(v);

                    return (
                        <div
                            role="option"
                            id={`ntAo${i}`}
                            key={v || '-'}
                            hidden={!shown}
                            data-v={v}
                            aria-selected={v === (note.work ?? '')}
                            className={`${v === actV ? 'act' : ''}${np ? ' np' : ''}`.trim() || undefined}
                            onMouseMove={() => setAct(vis.findIndex((o) => o[0] === v))}
                            onClick={() => onPick(v)}
                        >
                            <span>{t}</span>
                            {np && I.lock14}
                            {k && <small>{k}</small>}
                            {I.tick15}
                        </div>
                    );
                })}
            </div>
        </div>
    );
}
