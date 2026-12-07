import { Link, router } from '@inertiajs/react';
import { ReactNode, useEffect, useRef, useState } from 'react';
import { json, xsrf } from '../../lib/http';
import { heading } from '../../lib/headings';
import { plainName, tone } from '../../lib/tone';
import { plural } from '../../lib/text';
import { useStrip } from '../../lib/useStrip';
import { KSelect, SaveState, Unfold } from './Controls';
import { BackSmall, Chevron, Close, Plus, Search } from './Icons';
import { Plan, Char, Entry, Api, Go } from './plan/types';
import { NameInput, DeleteRow, Head, Act, RelLabel } from './plan/shared';
import { NotesField } from './plan/NotesField';
import { CharsView } from './plan/characters';
import { WorldView } from './plan/world';
import { PointText, ThreadTools } from './plan/plot';
import { ResList, ResView, SearchView } from './plan/research';

/** How the work names its parts ("Part One"), set by the work page. */
export type PartLook = { word: string; style: string; show: boolean };
let LOOK: PartLook = { word: 'Part', style: 'chapter_word', show: true };
const partLabel = (n: number | null, title: string | null) => (n && LOOK.show ? heading(n, LOOK.word || 'Part', LOOK.style) : title);

const NAMES: Record<string, string> = { ch: 'Characters', plot: 'Plot', world: 'World', res: 'Research', notes: 'Notes' };
const COLS = ['var(--accent)', 'var(--plum)', 'var(--wine)', 'var(--muted)', 'var(--deep)', 'var(--blush)'];

/* ---------------------------------------------------------------- the chapter strip: POV, in it, not written yet */
function Strip({ chapters, mark, slug }: { chapters: Plan['chapters']; mark: (id: number) => '' | 'p' | 'i'; slug: string }) {
    if (!chapters.length) {
        return <p className="pl-none">No chapters yet.</p>;
    }
    const parts: { name: string | null; number: number | null; list: Plan['chapters'] }[] = [];
    chapters.forEach((c) => {
        const last = parts[parts.length - 1];
        if (!last || last.number !== c.partNumber) {
            parts.push({ name: c.part, number: c.partNumber, list: [c] });
        } else {
            last.list.push(c);
        }
    });

    return (
        <>
            <div className="pl-strip">
                {parts.map((p, k) => (
                    <div className="pl-sp" key={k}>
                        {p.name !== null && <span className="pn">{partLabel(p.number, p.name)}</span>}
                        <div className="pl-sqs">
                            {p.list.map((c) => {
                                const m = mark(c.id);
                                const cls = m || (c.written ? '' : 'u');

                                return (
                                    <Link key={c.id} href={`/works/${slug}/write/${c.id}`} className={`sq ${cls}`} aria-label={`Chapter ${c.number}${m === 'p' ? ', POV' : m === 'i' ? ', in it' : ''}`} title={c.title}>
                                        {c.number}
                                    </Link>
                                );
                            })}
                        </div>
                    </div>
                ))}
            </div>
            <div className="pl-lg">
                <span>
                    <i className="sq p" />
                    POV
                </span>
                <span>
                    <i className="sq i" />
                    In it
                </span>
                <span>
                    <i className="sq u" />
                    Not written
                </span>
            </div>
        </>
    );
}

/**
 * A work's plan, as approved: novels get Characters, Plot (points on threads, placed in chapters), World and
 * Research; stories, essays and collections get Notes and Research. Everything saves as she types.
 */
export default function PlanTab({ slug, kind, initial, setSave, parts }: { slug: string; kind: string; initial: Plan; setSave: (s: SaveState) => void; parts: PartLook }) {
    LOOK = parts;
    const [plan, setPlan] = useState(initial);
    const q0 = new URLSearchParams(window.location.search);
    const [sec, setSec] = useState(() => (initial.sections.includes(q0.get('s') ?? '') ? q0.get('s')! : initial.sections[0]));
    const [open, setOpen] = useState<number | null>(() => (q0.get('e') ? Number(q0.get('e')) : null));
    const [query, setQuery] = useState('');
    const [tocOpen, setTocOpen] = useState(false);
    const [phoneSearch, setPhoneSearch] = useState(false);
    const main = useRef<HTMLDivElement>(null);
    const base = `/works/${slug}/plan`;

    async function api(method: 'POST' | 'PATCH' | 'DELETE', path: string, body?: Record<string, unknown>): Promise<Plan | null> {
        setSave('saving');
        const { status, data } = await json<{ plan: Plan; errors: Record<string, string[]> }>(method, `${base}/${path}`, body);
        if ((status !== 200 && status !== 201) || !data.plan) {
            setSave('bad');

            return null;
        }
        setPlan(data.plan);
        setSave('saved');

        return data.plan;
    }

    async function upload(kind: 'img' | 'file', file: File): Promise<Plan | null> {
        const form = new FormData();
        form.append('kind', kind);
        form.append('file', file);
        setSave('saving');
        const res = await fetch(`${base}/research`, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': xsrf() }, body: form }).catch(() => null);
        const data = res ? await res.json().catch(() => ({})) : {};
        if (!res?.ok || !data.plan) {
            setSave('bad');

            return null;
        }
        setPlan(data.plan);
        setSave('saved');

        return data.plan;
    }

    /* the address follows what's open; each change settles in */
    function go(s: string, e: number | null = null) {
        setSec(s);
        setOpen(e);
        setQuery('');
        setTocOpen(false);
        router.replace({ url: `/works/${slug}?tab=plan&s=${s}${e ? `&e=${e}` : ''}`, preserveScroll: true, preserveState: true });
    }
    useEffect(() => {
        const el = main.current;
        if (!el) {
            return;
        }
        [...el.children].forEach((c, i) => (c as HTMLElement).style.setProperty('--k', String(i)));
        el.classList.remove('settle');
        void el.offsetWidth;
        el.classList.add('settle');
    }, [sec, open, query === '']);

    const counts: Record<string, number | null> = {
        ch: plan.chars.length,
        plot: plan.points.length,
        world: plan.groups.reduce((a, g) => a + g.entries.length, 0),
        res: plan.research.length || null,
        notes: null,
    };
    const toc = plan.sections.map((s) => (
        <a
            key={s}
            href="#"
            className={sec === s && !query ? 'on' : undefined}
            aria-current={sec === s && !query ? 'true' : undefined}
            onClick={(e) => {
                e.preventDefault();
                go(s);
            }}
        >
            <span>{NAMES[s]}</span>
            {counts[s] ? <small>{counts[s]}</small> : null}
        </a>
    ));
    const searchBox = (id: string) => (
        <label className={`pl-q${query ? ' has' : ''}`}>
            <span className="sr">Search the plan</span>
            <Search />
            <input className="pl-qi" id={id} value={query} placeholder="Search the plan" autoComplete="off" onChange={(e) => setQuery(e.target.value)} />
            <button className="ad-ic pl-qx" type="button" aria-label="Clear search" hidden={!query} onClick={() => setQuery('')}>
                <Close size={16} />
            </button>
        </label>
    );

    let body: ReactNode;
    if (query.trim()) {
        body = <SearchView plan={plan} q={query.trim()} go={go} />;
    } else if (sec === 'notes') {
        body = <NotesField key="pnotes" html={plan.notes} big label="Notes" placeholder={`Notes for this ${kind === 'collection' ? 'collection' : kind}`} onSave={(h) => api('PATCH', 'notes', { html: h })} />;
    } else if (sec === 'ch') {
        const c = plan.chars.find((x) => x.id === open);
        body = c ? <CharView key={c.id} c={c} plan={plan} slug={slug} api={api} go={go} /> : <CharsView plan={plan} api={api} go={go} />;
    } else if (sec === 'world') {
        const g = plan.groups.find((x) => x.entries.some((e) => e.id === open));
        const e = g?.entries.find((x) => x.id === open);
        body = e && g ? <EntryView key={e.id} e={e} group={g.id} plan={plan} slug={slug} api={api} go={go} /> : <WorldView plan={plan} api={api} go={go} />;
    } else if (sec === 'plot') {
        body = <PlotView plan={plan} api={api} />;
    } else {
        const r = plan.research.find((x) => x.id === open);
        body = r ? <ResView key={r.id} r={r} plan={plan} api={api} go={go} /> : <ResList plan={plan} api={api} upload={upload} go={go} />;
    }

    return (
        <div className="pl" id="plRoot">
            <div className="pl-ph">
                <button className="b-toc-ph pl-tocph" type="button" aria-expanded={tocOpen} onClick={() => setTocOpen(!tocOpen)}>
                    <span>{NAMES[sec]}</span>
                    <Chevron />
                </button>
                <button className="ad-ic pl-qb" type="button" aria-label="Search the plan" onClick={() => setPhoneSearch(!phoneSearch)}>
                    <Search />
                </button>
            </div>
            <Unfold show={tocOpen} className="pl-tocf">
                <nav className="pl-tocm" aria-label="Plan">
                    {toc}
                </nav>
            </Unfold>
            <Unfold show={phoneSearch} className="pl-qf">
                {searchBox('plQ2')}
            </Unfold>
            <div className="pl-set">
                <div className="pl-side">
                    {searchBox('plQ')}
                    <nav className="b-toc pl-toc" aria-label="Plan">
                        {toc}
                    </nav>
                </div>
                <div className="pl-main" id="plMain" ref={main}>
                    {body}
                </div>
            </div>
        </div>
    );
}

function CharView({ c, plan, slug, api, go }: { c: Char; plan: Plan; slug: string; api: Api; go: Go }) {
    const [name, setName] = useState(c.name);
    const [typed, setTyped] = useState(c.typedAs || plainName(c.name));
    const [role, setRole] = useState(c.role);
    const [aka, setAka] = useState(c.aliases);
    const [akaOpen, setAkaOpen] = useState(false);
    const [akaText, setAkaText] = useState('');
    const [relOpen, setRelOpen] = useState(false);
    const others = plan.chars.filter((o) => o.id !== c.id && !c.links.some((l) => l.to === o.id));
    const [relWho, setRelWho] = useState(others[0]?.id ?? 0);
    const [relHow, setRelHow] = useState('');
    const timers = useRef<Record<string, number>>({});
    const later = (key: string, body: Record<string, unknown>) => {
        window.clearTimeout(timers.current[key]);
        timers.current[key] = window.setTimeout(() => api('PATCH', `characters/${c.id}`, body), 500);
    };
    const pov = new Set(c.pov);
    const inIt = new Set(c.in);

    return (
        <>
            <a
                className="k-back pl-back"
                href="#"
                onClick={(e) => {
                    e.preventDefault();
                    go('ch');
                }}
            >
                <BackSmall />
                Characters
            </a>
            <h2 className="pl-h" id="pfH">
                {name || 'New character'}
            </h2>
            <div className="pl-two">
                <div className="pl-l">
                    <div className="pl-fs">
                        <div className="k-f">
                            <label className="k-fl" htmlFor="pfN">
                                Name
                            </label>
                            <NameInput
                                id="pfN"
                                field="n"
                                value={name}
                                onChange={(v) => {
                                    setName(v);
                                    if (v.trim()) {
                                        later('name', { name: v.trim() });
                                    }
                                }}
                            />
                        </div>
                        <div className="k-f">
                            <label className="k-fl" htmlFor="pfT">
                                Typed as
                            </label>
                            <NameInput
                                id="pfT"
                                field="t"
                                value={typed}
                                onChange={(v) => {
                                    setTyped(v);
                                    later('typed', { typedAs: v.trim() || null });
                                }}
                            />
                        </div>
                        <div className="k-f wide">
                            <span className="k-fl">Also called</span>
                            <div className="pl-chips" id="pfA">
                                {aka.map((a, i) => (
                                    <span className="pl-chip" key={a + i}>
                                        {a}
                                        <button
                                            type="button"
                                            aria-label={`Remove ${a}`}
                                            onClick={() => {
                                                const next = aka.filter((_, k) => k !== i);
                                                setAka(next);
                                                api('PATCH', `characters/${c.id}`, { aliases: next });
                                            }}
                                        >
                                            <Close size={14} width={2} />
                                        </button>
                                    </span>
                                ))}
                                <span className="pl-akaw">
                                    {!akaOpen && (
                                        <button className="pl-chip lk pl-add" type="button" onClick={() => setAkaOpen(true)}>
                                            <Plus />
                                            Add
                                        </button>
                                    )}
                                    {akaOpen && (
                                        <span className="pl-akai">
                                            <input
                                                id="pfAI"
                                                autoFocus
                                                placeholder="e.g. A-Wei1"
                                                autoComplete="off"
                                                spellCheck={false}
                                                aria-label="Also called"
                                                value={akaText}
                                                onChange={(e) => setAkaText(/[A-Za-zÜüVv][1-5]/.test(e.target.value) ? tone(e.target.value) : e.target.value)}
                                                onBlur={() => !akaText.trim() && setAkaOpen(false)}
                                                onKeyDown={(e) => {
                                                    if (e.key === 'Escape') {
                                                        setAkaOpen(false);
                                                    }
                                                    if (e.key === 'Enter' && akaText.trim()) {
                                                        e.preventDefault();
                                                        const next = [...aka, akaText.trim()];
                                                        setAka(next);
                                                        setAkaText('');
                                                        api('PATCH', `characters/${c.id}`, { aliases: next });
                                                    }
                                                }}
                                            />
                                        </span>
                                    )}
                                </span>
                            </div>
                        </div>
                        <div className="k-f wide">
                            <label className="k-fl" htmlFor="pfR">
                                Role
                            </label>
                            <span className="k-in">
                                <input
                                    id="pfR"
                                    value={role}
                                    autoComplete="off"
                                    onChange={(e) => {
                                        setRole(e.target.value);
                                        later('role', { role: e.target.value });
                                    }}
                                />
                            </span>
                        </div>
                    </div>
                    <div className="k-f pl-nf">
                        <span className="k-fl" id="pfNL">
                            Notes
                        </span>
                        <NotesField html={c.notes} labelledBy="pfNL" placeholder="Anything about them" onSave={(h) => api('PATCH', `characters/${c.id}`, { notes: h })} />
                    </div>
                </div>
                <div className="pl-r">
                    <section className="pl-blk">
                        <div className="pl-bh">
                            <h3>Chapters</h3>
                            <span className="k-meta">
                                POV {c.pov.length} · in {new Set([...c.pov, ...c.in]).size}
                            </span>
                        </div>
                        <Strip chapters={plan.chapters} slug={slug} mark={(id) => (pov.has(id) ? 'p' : inIt.has(id) ? 'i' : '')} />
                    </section>
                    <section className="pl-blk">
                        <div className="pl-bh">
                            <h3>Relationships</h3>
                        </div>
                        <div className="pl-rels" id="pfRels">
                            {c.links.map((l) => {
                                const o = plan.chars.find((x) => x.id === l.to);

                                return o ? (
                                    <div className="pl-rel" key={l.id}>
                                        <a
                                            href="#"
                                            className="nm"
                                            onClick={(e) => {
                                                e.preventDefault();
                                                go('ch', o.id);
                                            }}
                                        >
                                            {o.name}
                                        </a>
                                        <RelLabel initial={l.label} onSave={(v) => api('PATCH', `links/${l.id}`, { label: v })} />
                                        <button className="ad-ic" type="button" aria-label={`Remove ${o.name}`} onClick={() => api('DELETE', `links/${l.id}`)}>
                                            <Close size={16} />
                                        </button>
                                    </div>
                                ) : null;
                            })}
                            {!c.links.length && <p className="pl-none">No relationships yet.</p>}
                        </div>
                        {others.length > 0 && (
                            <button className="w-act" type="button" onClick={() => setRelOpen(!relOpen)}>
                                <Plus />
                                Add a relationship
                            </button>
                        )}
                        <Unfold show={relOpen} id="plRelU">
                            <div className="pl-reladd">
                                <div className="k-f">
                                    <span className="k-fl" id="plRelL0">
                                        Who
                                    </span>
                                    <KSelect id="plRelS" labelledBy="plRelL0" value={String(relWho)} options={others.map((o) => ({ value: String(o.id), label: o.name }))} onPick={(v) => setRelWho(Number(v))} />
                                </div>
                                <div className="k-f">
                                    <label className="k-fl" htmlFor="plRelL">
                                        How
                                    </label>
                                    <span className="k-in">
                                        <input id="plRelL" placeholder="e.g. Older brother" autoComplete="off" value={relHow} onChange={(e) => setRelHow(e.target.value)} />
                                    </span>
                                </div>
                                <div className="pl-nb">
                                    <button
                                        className="k-btn sm"
                                        type="button"
                                        onClick={async () => {
                                            if (relWho && (await api('POST', 'links', { character: c.id, to: relWho, label: relHow.trim() || null }))) {
                                                setRelOpen(false);
                                                setRelHow('');
                                            }
                                        }}
                                    >
                                        <span>Add</span>
                                    </button>
                                    <button className="w-act" type="button" onClick={() => setRelOpen(false)}>
                                        Cancel
                                    </button>
                                </div>
                            </div>
                        </Unfold>
                    </section>
                </div>
            </div>
            <DeleteRow label="Delete this character" question={`Delete ${c.name} from the plan?`} onDelete={async () => (await api('DELETE', `characters/${c.id}`)) && go('ch')} />
        </>
    );
}

function EntryView({ e, group, plan, slug, api, go }: { e: Entry; group: number; plan: Plan; slug: string; api: Api; go: Go }) {
    const [name, setName] = useState(e.name);
    const [typed, setTyped] = useState(e.typedAs || plainName(e.name));
    const [desc, setDesc] = useState(e.description);
    const timers = useRef<Record<string, number>>({});
    const later = (key: string, body: Record<string, unknown>) => {
        window.clearTimeout(timers.current[key]);
        timers.current[key] = window.setTimeout(() => api('PATCH', `entries/${e.id}`, body), 500);
    };
    const inIt = new Set(e.in);

    return (
        <>
            <a
                className="k-back pl-back"
                href="#"
                onClick={(ev) => {
                    ev.preventDefault();
                    go('world');
                }}
            >
                <BackSmall />
                World
            </a>
            <h2 className="pl-h" id="pfH">
                {name || 'New entry'}
            </h2>
            <div className="pl-two">
                <div className="pl-l">
                    <div className="pl-fs">
                        <div className="k-f">
                            <label className="k-fl" htmlFor="pfN">
                                Name
                            </label>
                            <NameInput id="pfN" field="n" value={name} onChange={(v) => (setName(v), v.trim() && later('name', { name: v.trim() }))} />
                        </div>
                        <div className="k-f">
                            <label className="k-fl" htmlFor="pfT">
                                Typed as
                            </label>
                            <NameInput id="pfT" field="t" value={typed} onChange={(v) => (setTyped(v), later('typed', { typedAs: v.trim() || null }))} />
                        </div>
                        <div className="k-f">
                            <span className="k-fl" id="pfGL">
                                Group
                            </span>
                            <KSelect id="pfG" labelledBy="pfGL" value={String(group)} options={plan.groups.map((g) => ({ value: String(g.id), label: g.name }))} onPick={(v) => api('PATCH', `entries/${e.id}`, { group: Number(v) })} />
                        </div>
                        <div className="k-f">
                            <label className="k-fl" htmlFor="pfD">
                                Short line
                            </label>
                            <span className="k-in">
                                <input id="pfD" value={desc} autoComplete="off" onChange={(ev) => (setDesc(ev.target.value), later('desc', { description: ev.target.value || null }))} />
                            </span>
                        </div>
                    </div>
                    <div className="k-f pl-nf">
                        <span className="k-fl" id="pfNL">
                            Notes
                        </span>
                        <NotesField html={e.notes} labelledBy="pfNL" placeholder="Anything about it" onSave={(h) => api('PATCH', `entries/${e.id}`, { notes: h })} />
                    </div>
                </div>
                <div className="pl-r">
                    <section className="pl-blk">
                        <div className="pl-bh">
                            <h3>Chapters</h3>
                            <span className="k-meta">in {e.in.length}</span>
                        </div>
                        <Strip chapters={plan.chapters} slug={slug} mark={(id) => (inIt.has(id) ? 'i' : '')} />
                    </section>
                </div>
            </div>
            <DeleteRow label="Delete this entry" question={`Delete ${e.name} from the plan?`} onDelete={async () => (await api('DELETE', `entries/${e.id}`)) && go('world')} />
        </>
    );
}

function PlotView({ plan, api }: { plan: Plan; api: Api }) {
    const [follow, setFollow] = useState<number | null>(null);
    const [threadForm, setThreadForm] = useState(false);
    const [tName, setTName] = useState('');
    const [folded, setFolded] = useState<Record<string, boolean>>({});
    const [fresh, setFresh] = useState<number | null>(null);
    const pts = plan.points.filter((p) => !follow || p.thread === follow);
    const order = new Map(plan.chapters.map((c, i) => [c.id, i]));
    const groups: { key: string; part: string | null; label: ReactNode; points: Plan['points'] }[] = [];
    const sorted = pts.slice().sort((a, b) => (a.item === null ? 1e9 : order.get(a.item) ?? 1e9) - (b.item === null ? 1e9 : order.get(b.item) ?? 1e9));
    sorted.forEach((p) => {
        const ch = plan.chapters.find((c) => c.id === p.item);
        const key = ch ? `p:${ch.partNumber ?? 0}` : 'none';
        let g = groups.find((x) => x.key === key);
        if (!g) {
            g = { key, part: ch?.part ?? null, label: ch?.partNumber && LOOK.show ? heading(ch.partNumber, LOOK.word || 'Part', LOOK.style) : null, points: [] };
            groups.push(g);
        }
        g.points.push(p);
    });
    const thread = (id: number) => plan.threads.find((t) => t.id === id) ?? plan.threads[0];
    const threadStrip = useStrip();
    const chOptions = [{ value: '', label: 'No chapter' }, ...plan.chapters.map((c) => ({ value: String(c.id), label: `${c.number} · ${c.title || `Chapter ${c.number}`}` }))];

    return (
        <>
            <Head meta={`${plural(plan.points.length, 'point')} · ${plural(plan.threads.length, 'thread')}`}>
                <Act
                    label="New point"
                    disabledReason={plan.threads.length ? undefined : 'Add a thread first'}
                    onClick={async () => {
                        const p = await api('POST', 'points', { thread: follow ?? plan.threads[0]?.id, item: null, text: '…' });
                        const made = p?.points[p.points.length - 1];
                        if (made) {
                            setFresh(made.id);
                        }
                    }}
                />
                <Act label="New thread" onClick={() => (setThreadForm(!threadForm), setTName(''))} />
            </Head>
            <div className="k-pills pl-pills pl-ths pl-strip1" role="radiogroup" aria-label="Threads" ref={threadStrip}>
                <label className="k-pill">
                    <input type="radio" name="plth" checked={follow === null} onChange={() => setFollow(null)} />
                    <span>All</span>
                </label>
                {plan.threads.map((t) => (
                    <label className="k-pill" key={t.id}>
                        <input type="radio" name="plth" checked={follow === t.id} onChange={() => setFollow(t.id)} />
                        <span>
                            <i className="pl-td" style={{ '--tc': COLS[t.colour % 6] } as React.CSSProperties} />
                            {t.name}
                            <small>{plan.points.filter((p) => p.thread === t.id).length}</small>
                        </span>
                    </label>
                ))}
            </div>
            <Unfold show={threadForm} id="plTU">
                <div className="pl-new">
                    <div className="k-f">
                        <label className="k-fl" htmlFor="plTI">
                            Thread name
                        </label>
                        <span className="k-in">
                            <input id="plTI" autoComplete="off" placeholder="e.g. The letters" value={tName} onChange={(e) => setTName(e.target.value)} />
                        </span>
                    </div>
                    <div className="pl-nb">
                        <button className="k-btn sm" type="button" onClick={async () => tName.trim() && (await api('POST', 'threads', { name: tName.trim() })) && setThreadForm(false)}>
                            <span>Create</span>
                        </button>
                        <button className="w-act" type="button" onClick={() => setThreadForm(false)}>
                            Cancel
                        </button>
                    </div>
                </div>
            </Unfold>
            {!pts.length && <p className="pl-empty">No plot points yet.</p>}
            {groups.map((g) => (
                <div key={g.key}>
                    <div className={`pl-part${folded[g.key] ? ' fold' : ''}`}>
                        <button className="fb" type="button" aria-expanded={!folded[g.key]} aria-label="Fold" onClick={() => setFolded({ ...folded, [g.key]: !folded[g.key] })}>
                            <Chevron size={16} />
                        </button>
                        {g.label && <span className="n">{g.label}</span>}
                        {g.key === 'none' ? <h3 className="un">Not in a chapter yet</h3> : g.part ? <h3>{g.part}</h3> : <h3 className="un">Chapters</h3>}
                        <span className="k-meta">
                            {plural(g.points.length, 'point')}
                        </span>
                    </div>
                    <Unfold show={!folded[g.key]} className="pl-gfu">
                        <div className="pl-bts">
                            {g.points.map((p) => {
                                const t = thread(p.thread);

                                return (
                                    <div className="pl-bt" key={p.id} style={{ '--tc': COLS[(t?.colour ?? 0) % 6] } as React.CSSProperties} tabIndex={-1}>
                                        <KSelect
                                            className="pl-ths1"
                                            buttonClassName="k-sbtn bar"
                                            label={`Thread: ${t?.name ?? ''}`}
                                            value={String(p.thread)}
                                            display={<span className="v sr">{t?.name}</span>}
                                            options={plan.threads.map((x) => ({ value: String(x.id), label: x.name }))}
                                            onPick={(v) => api('PATCH', `points/${p.id}`, { thread: Number(v) })}
                                        />
                                        <PointText initial={p.text === '…' ? '' : p.text} autoFocus={fresh === p.id} onSave={(v) => api('PATCH', `points/${p.id}`, { text: v || '…' })} />
                                        <KSelect
                                            className="pl-chs"
                                            buttonClassName="k-sbtn"
                                            label="Chapter"
                                            value={p.item ? String(p.item) : ''}
                                            display={
                                                <>
                                                    <span className="v">{p.item ? `Ch. ${plan.chapters.find((c) => c.id === p.item)?.number ?? ''}` : 'No chapter'}</span>
                                                    <Chevron />
                                                </>
                                            }
                                            options={chOptions}
                                            onPick={(v) => api('PATCH', `points/${p.id}`, { item: v ? Number(v) : null })}
                                        />
                                        <button className="ad-ic pl-bx" type="button" aria-label="Delete point" onClick={() => api('DELETE', `points/${p.id}`)}>
                                            <Close size={16} />
                                        </button>
                                    </div>
                                );
                            })}
                        </div>
                    </Unfold>
                </div>
            ))}
            {follow && plan.threads.length > 1 && (
                <ThreadTools key={follow} thread={thread(follow)!} api={api} onGone={() => setFollow(null)} />
            )}
        </>
    );
}
