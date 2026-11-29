import "../../../../css/admin/people.css";
import "../../../../css/admin/site.css";
import { useRef, useState } from 'react';
import { Unfold, wait } from '../Controls';
import { Close, Plus } from '../Icons';
import { prefersReducedMotion } from '../../../lib/motion';
import { GENRES } from './options';
import { Settings, FormProps } from './types';

/* ---------------------------------------------------------------- genre: up to two */
export function GenreField({ w, set, suggestions }: { w: Settings; set: FormProps['set']; suggestions: string[] }) {
    const [adding, setAdding] = useState(false);
    const [query, setQuery] = useState('');
    const [open, setOpen] = useState(false);
    const [act, setAct] = useState(-1);
    const [fresh, setFresh] = useState('');
    const [leaving, setLeaving] = useState('');
    const input = useRef<HTMLInputElement>(null);
    const norm = (t: string) => t.trim().replace(/\s+/g, ' ').toLowerCase();
    const all = [...new Set([...GENRES, ...suggestions])];
    const options = all.filter((g) => !w.genres.some((x) => norm(x) === norm(g)) && (!norm(query) || norm(g).includes(norm(query))));

    function commit(genres: string[]) {
        set({ genres }, { genres });
    }

    function add(v: string) {
        v = v.trim().replace(/\s+/g, ' ');
        if (!v || w.genres.length >= 2 || w.genres.some((x) => norm(x) === norm(v))) {
            return;
        }
        const next = [...w.genres, v];
        setQuery('');
        setFresh(v);
        commit(next);
        setOpen(false);
        if (next.length >= 2) {
            setAdding(false);
        } else {
            input.current?.focus();
        }
    }

    async function remove(t: string) {
        setLeaving(t);
        await wait(prefersReducedMotion() ? 0 : 260);
        setLeaving('');
        commit(w.genres.filter((x) => x !== t));
    }

    return (
        <div className="k-f nov" id="f-ge">
            <span className="k-fl" id="l-ge">
                Genre
            </span>
            <div className="k-chips" id="gen">
                {w.genres.map((t) => (
                    <span key={t} className={`k-chip${t === fresh ? ' hi' : ''}${t === leaving ? ' bye' : ''}`}>
                        {t}
                        <button type="button" aria-label={`Remove ${t}`} onClick={() => remove(t)}>
                            <Close size={14} width={2} />
                        </button>
                    </span>
                ))}
                {w.genres.length < 2 && (
                    <button
                        type="button"
                        className="k-l"
                        onClick={() => {
                            setAdding(true);
                            window.setTimeout(() => input.current?.focus(), 60);
                        }}
                    >
                        <Plus />
                        <span>Add genre</span>
                    </button>
                )}
            </div>
            <Unfold show={adding && w.genres.length < 2} id="genU">
                <div className={`k-select k-combo${open && options.length ? ' open' : ''}`} id="genC">
                    <span className="k-in sm">
                        <input
                            id="genI"
                            ref={input}
                            role="combobox"
                            aria-autocomplete="list"
                            aria-expanded={open && options.length > 0}
                            aria-controls="genL"
                            aria-label="Genre"
                            aria-activedescendant={act >= 0 ? `genL-o${act}` : undefined}
                            placeholder="Add a genre, then Enter"
                            autoComplete="off"
                            spellCheck={false}
                            value={query}
                            onFocus={() => setOpen(true)}
                            onChange={(e) => {
                                setQuery(e.target.value);
                                setAct(-1);
                                setOpen(true);
                            }}
                            onBlur={() => window.setTimeout(() => setOpen(false), 120)}
                            onKeyDown={(e) => {
                                if (e.key === 'Escape') {
                                    e.stopPropagation();
                                    if (open) {
                                        setOpen(false);
                                    } else {
                                        setAdding(false);
                                    }
                                } else if (e.key === 'ArrowDown') {
                                    e.preventDefault();
                                    setOpen(true);
                                    if (options.length) {
                                        setAct((act + 1) % options.length);
                                    }
                                } else if (e.key === 'ArrowUp') {
                                    e.preventDefault();
                                    if (options.length) {
                                        setAct(act <= 0 ? options.length - 1 : act - 1);
                                    }
                                } else if (e.key === 'Enter') {
                                    e.preventDefault();
                                    add(open && act >= 0 ? options[act] : query);
                                }
                            }}
                        />
                    </span>
                    <div className="k-lb" role="listbox" id="genL" tabIndex={-1} aria-label="Genres" onMouseDown={(e) => e.preventDefault()}>
                        {options.map((g, i) => (
                            <div key={g} role="option" id={`genL-o${i}`} aria-selected={false} className={i === act ? 'act' : undefined} onClick={() => add(g)}>
                                <span>{g}</span>
                            </div>
                        ))}
                    </div>
                </div>
            </Unfold>
        </div>
    );
}
