import "../../../../css/admin/notes.css";
import { CSSProperties, useEffect, useRef, useState } from 'react';
import { WorkSummary } from '../../../types/admin';
import { prefersReducedMotion as RM } from '../../../lib/motion';
import { WORK_KIND } from './constants';
import { I } from './icons';

/* ------------------------------------------------------------------ Add a work (to the welcome letter) */
export function AddWork({ cls, style, box, works, onPick }: { cls: string; style: CSSProperties; box: React.RefObject<HTMLDivElement>; works: WorkSummary[]; onPick: (w: WorkSummary) => void }) {
    const [find, setFind] = useState('');
    const [act, setAct] = useState(0);
    const input = useRef<HTMLInputElement>(null);
    const vis = works.filter((w) => !find.trim() || w.title.toLowerCase().includes(find.trim().toLowerCase()));
    const cur = vis[Math.min(act, vis.length - 1)];

    useEffect(() => {
        window.setTimeout(() => input.current?.focus(), RM() ? 0 : 60);
    }, []);
    useEffect(() => {
        (box.current?.querySelector('.nt-lbl .act') as HTMLElement | null)?.scrollIntoView({ block: 'nearest' });
    }, [act, find]);

    return (
        <div className={`${cls} nt-lbp`} role="dialog" aria-label="Add a work" ref={box} style={style}>
            <label className="k-search nt-lbq">
                {I.search}
                <input
                    ref={input}
                    placeholder="Find a work"
                    aria-label="Find a work"
                    role="combobox"
                    aria-controls="nwAL"
                    aria-expanded="true"
                    autoComplete="off"
                    aria-activedescendant={cur ? `nwAo${cur.slug}` : undefined}
                    value={find}
                    onChange={(e) => (setFind(e.target.value), setAct(0))}
                    onKeyDown={(e) => {
                        if (e.key === 'ArrowDown') {
                            e.preventDefault();
                            setAct((a) => Math.min(vis.length - 1, a + 1));
                        } else if (e.key === 'ArrowUp') {
                            e.preventDefault();
                            setAct((a) => Math.max(0, a - 1));
                        } else if (e.key === 'Enter' && cur) {
                            e.preventDefault();
                            onPick(cur);
                        }
                    }}
                />
            </label>
            <div className="nt-lbl" role="listbox" id="nwAL">
                {vis.map((w) => (
                    <div role="option" id={`nwAo${w.slug}`} key={w.slug} aria-selected="false" className={w === cur ? 'act' : undefined} onMouseMove={() => setAct(vis.indexOf(w))} onClick={() => onPick(w)}>
                        <span>{w.title}</span>
                        <small>{WORK_KIND[w.kind] ?? ''}</small>
                    </div>
                ))}
            </div>
        </div>
    );
}
