import { useRef, useState } from 'react';
import { plural } from '../../../lib/text';
import { useStrip } from '../../../lib/useStrip';
import { KSelect, Unfold } from '../Controls';
import { BackSmall, Chevron, Close, Plus, Launch, LinkIcon, Picture, Lines, Sheet } from '../Icons';
import { NotesField } from './NotesField';
import { fold, host, size, textOf } from './format';
import { DeleteRow } from './shared';
import { Plan, Res, Api, Go } from './types';

const RK: Record<Res['kind'], [() => JSX.Element, string]> = { link: [() => <LinkIcon size={19} />, 'Link'], img: [() => <Picture size={19} />, 'Image'], note: [() => <Lines size={19} />, 'Note'], file: [() => <Sheet size={19} />, 'File'] };

/* ---------------------------------------------------------------- research */
export function ResList({ plan, api, upload, go }: { plan: Plan; api: Api; upload: (k: 'img' | 'file', f: File) => Promise<Plan | null>; go: Go }) {
    const [menu, setMenu] = useState(false);
    const [filter, setFilter] = useState<'all' | Res['kind']>('all');
    const strip = useStrip();
    const [linkForm, setLinkForm] = useState(false);
    const [url, setUrl] = useState('');
    const [busy, setBusy] = useState(false);
    const file = useRef<HTMLInputElement>(null);
    const pending = useRef<'img' | 'file'>('img');
    const shown = plan.research.filter((r) => filter === 'all' || r.kind === filter);
    const opened = (p: Plan | null) => {
        const made = p?.research[p.research.length - 1];
        if (made) {
            go('res', made.id);
        }
    };
    const tieName = (t: string) => {
        const [k, id] = t.split(':');
        const n = Number(id);

        return k === 'c' ? plan.chars.find((c) => c.id === n)?.name : k === 'e' ? plan.groups.flatMap((g) => g.entries).find((e) => e.id === n)?.name : k === 't' ? plan.threads.find((x) => x.id === n)?.name : plan.chapters.find((c) => c.id === n) ? `Ch. ${plan.chapters.find((c) => c.id === n)!.number}` : undefined;
    };
    /* the Goes with column only takes room when something in the list has one */
    const hasTies = shown.some((r) => r.ties.some((t) => tieName(t)));

    return (
        <>
            <div className="pl-hd">
                <span className="k-meta">
                    {plural(plan.research.length, 'item')}
                </span>
                <div className="pl-addw">
                    <button className="k-l pl-a" type="button" aria-haspopup="menu" aria-expanded={menu} id="plAdd" onClick={() => setMenu(!menu)}>
                        <Plus />
                        <span>Add</span>
                    </button>
                    <div className={`pl-menu${menu ? ' open' : ''}`} role="menu" id="plMenu" aria-labelledby="plAdd">
                        {(['link', 'img', 'note', 'file'] as const).map((k) => {
                            const [Icon, label] = RK[k];

                            return (
                                <button
                                    key={k}
                                    type="button"
                                    role="menuitem"
                                    tabIndex={menu ? 0 : -1}
                                    onClick={async () => {
                                        setMenu(false);
                                        if (k === 'link') {
                                            setLinkForm(true);
                                            setUrl('');
                                        } else if (k === 'note') {
                                            opened(await api('POST', 'research', { kind: 'note', title: 'New note' }));
                                        } else {
                                            pending.current = k;
                                            if (file.current) {
                                                file.current.accept = k === 'img' ? 'image/jpeg,image/png,image/webp' : 'application/pdf';
                                                file.current.click();
                                            }
                                        }
                                    }}
                                >
                                    <Icon />
                                    <span>{label}</span>
                                </button>
                            );
                        })}
                    </div>
                </div>
            </div>
            <input type="file" ref={file} hidden onChange={async (e) => (e.target.files?.[0] && opened(await upload(pending.current, e.target.files[0])), (e.target.value = ''))} />
            <Unfold show={linkForm}>
                <div className="pl-new">
                    <div className="k-f">
                        <label className="k-fl" htmlFor="plLU">
                            Link
                        </label>
                        <span className="k-in">
                            <input id="plLU" placeholder="Paste a link" autoComplete="off" spellCheck={false} inputMode="url" value={url} onChange={(e) => setUrl(e.target.value)} />
                        </span>
                    </div>
                    <div className="pl-nb">
                        <button
                            className={`k-btn sm${busy ? ' busy' : ''}`}
                            type="button"
                            onClick={async () => {
                                const u = url.trim();
                                if (!u) {
                                    return;
                                }
                                setBusy(true);
                                const p = await api('POST', 'research', { kind: 'link', url: /^https?:\/\//i.test(u) ? u : `https://${u}` });
                                setBusy(false);
                                if (p) {
                                    setLinkForm(false);
                                    opened(p);
                                }
                            }}
                        >
                            <span>Add</span>
                        </button>
                        <button className="w-act" type="button" onClick={() => setLinkForm(false)}>
                            Cancel
                        </button>
                    </div>
                </div>
            </Unfold>
            <div className="k-pills pl-pills pl-strip1" role="radiogroup" aria-label="Show" ref={strip}>
                {(
                    [
                        ['all', 'All'],
                        ['link', 'Links'],
                        ['img', 'Images'],
                        ['note', 'Notes'],
                        ['file', 'Files'],
                    ] as const
                ).map(([v, l]) => (
                    <label className="k-pill" key={v}>
                        <input type="radio" name="plrf" checked={filter === v} onChange={() => setFilter(v)} />
                        <span>{l}</span>
                    </label>
                ))}
            </div>
            {shown.length ? (
                <div className={`pl-ris${hasTies ? '' : ' noties'}`}>
                    {shown.map((r) => {
                        const Icon = RK[r.kind][0];
                        const tie = r.ties.map(tieName).filter(Boolean)[0];

                        return (
                            <a
                                key={r.id}
                                href="#"
                                className="pl-ri"
                                onClick={(e) => {
                                    e.preventDefault();
                                    go('res', r.id);
                                }}
                            >
                                <span className="lead">
                                    {r.kind === 'img' && r.src ? (
                                        <span className="th">
                                            <img src={r.src} alt="" loading="lazy" />
                                        </span>
                                    ) : (
                                        <span className="th ic">
                                            <Icon />
                                        </span>
                                    )}
                                </span>
                                <span className="t">{r.title || 'Untitled'}</span>
                                {r.kind === 'link' ? (
                                    <span className="k-fact">
                                        <Launch />
                                        {host(r.url)}
                                    </span>
                                ) : (
                                    <span className="k-meta">{r.kind === 'file' ? (r.size ? size(r.size) : 'File') : RK[r.kind][1]}</span>
                                )}
                                {tie ? <span className="pl-tie">{tie}</span> : hasTies && <span />}
                            </a>
                        );
                    })}
                </div>
            ) : (
                <p className="pl-empty">Nothing saved yet.</p>
            )}
        </>
    );
}

export function ResView({ r, plan, api, go }: { r: Res; plan: Plan; api: Api; go: Go }) {
    const [title, setTitle] = useState(r.title);
    const [url, setUrl] = useState(r.url);
    const timers = useRef<Record<string, number>>({});
    const later = (key: string, body: Record<string, unknown>) => {
        window.clearTimeout(timers.current[key]);
        timers.current[key] = window.setTimeout(() => api('PATCH', `research/${r.id}`, body), 500);
    };
    const options: { value: string; label: string; kind: string }[] = [
        ...plan.chars.map((c) => ({ value: `c:${c.id}`, label: c.name, kind: 'Character' })),
        ...plan.groups.flatMap((g) => g.entries.map((e) => ({ value: `e:${e.id}`, label: e.name, kind: g.name }))),
        ...plan.threads.map((t) => ({ value: `t:${t.id}`, label: t.name, kind: 'Thread' })),
        ...plan.chapters.map((c) => ({ value: `i:${c.id}`, label: c.title || `Chapter ${c.number}`, kind: `Ch. ${c.number}` })),
    ];
    const name = (t: string) => options.find((o) => o.value === t)?.label;
    const free = options.filter((o) => !r.ties.includes(o.value));
    const Icon = RK[r.kind][0];

    return (
        <>
            <a
                className="k-back pl-back"
                href="#"
                onClick={(e) => {
                    e.preventDefault();
                    go('res');
                }}
            >
                <BackSmall />
                Research
            </a>
            <h2 className="pl-h sm" id="pfH">
                {title || `New ${RK[r.kind][1].toLowerCase()}`}
            </h2>
            <div className="pl-fs one">
                {r.kind === 'link' && (
                    <div className="k-f">
                        <label className="k-fl" htmlFor="pfU">
                            Link
                        </label>
                        <span className="k-in">
                            <input id="pfU" value={url} placeholder="Paste a link" autoComplete="off" spellCheck={false} inputMode="url" onChange={(e) => (setUrl(e.target.value), /^https?:\/\/\S+$/i.test(e.target.value.trim()) && later('url', { url: e.target.value.trim() }))} />
                        </span>
                        {url && (
                            <a className="k-l pl-open" href={url} target="_blank" rel="noopener noreferrer">
                                <span>Open</span>
                                <Launch />
                            </a>
                        )}
                    </div>
                )}
                {r.kind === 'img' && r.src && (
                    <div className="k-f">
                        <img className="pl-img" src={r.src} alt="" />
                    </div>
                )}
                {r.kind === 'file' && r.src && (
                    <div className="k-f">
                        <a className="k-l pl-open" href={r.src} target="_blank" rel="noopener noreferrer">
                            <Icon />
                            <span>Open {r.size ? `(${size(r.size)})` : ''}</span>
                        </a>
                    </div>
                )}
                <div className="k-f">
                    <label className="k-fl" htmlFor="pfTt">
                        Title
                    </label>
                    <span className="k-in">
                        <input id="pfTt" value={title} autoComplete="off" onChange={(e) => (setTitle(e.target.value), later('title', { title: e.target.value || null }))} />
                    </span>
                </div>
                <div className="k-f">
                    <span className="k-fl">Goes with</span>
                    <div className="pl-chips">
                        {r.ties.map((t) =>
                            name(t) ? (
                                <span className="pl-chip" key={t}>
                                    {name(t)}
                                    <button type="button" aria-label={`Remove ${name(t)}`} onClick={() => api('PATCH', `research/${r.id}`, { ties: r.ties.filter((x) => x !== t) })}>
                                        <Close size={14} width={2} />
                                    </button>
                                </span>
                            ) : null,
                        )}
                        {free.length > 0 && (
                            <KSelect
                                className="pl-tiesel"
                                buttonClassName="k-sbtn"
                                label="Goes with"
                                value="__"
                                display={
                                    <>
                                        <span className="v">
                                            <Plus />
                                            Add
                                        </span>
                                        <Chevron />
                                    </>
                                }
                                options={[{ value: '__', label: 'Add', add: true }, ...free.map((o) => ({ value: o.value, label: `${o.label} · ${o.kind}` }))]}
                                onPick={(v) => v !== '__' && api('PATCH', `research/${r.id}`, { ties: [...r.ties, v] })}
                            />
                        )}
                    </div>
                </div>
            </div>
            <div className="k-f pl-nf">
                <span className="k-fl" id="pfNL">
                    Note
                </span>
                <NotesField html={r.note} labelledBy="pfNL" placeholder="Write it down" onSave={(h) => api('PATCH', `research/${r.id}`, { note: h })} />
            </div>
            <DeleteRow label="Delete" question={`Delete ${title || 'this'} from Research?`} onDelete={async () => (await api('DELETE', `research/${r.id}`)) && go('res')} />
        </>
    );
}

/* ---------------------------------------------------------------- search the whole plan */
export function SearchView({ plan, q, go }: { plan: Plan; q: string; go: Go }) {
    const k = fold(q);
    const hit = (...s: string[]) => s.some((x) => x && fold(x).includes(k));
    const chars = plan.chars.filter((c) => hit(c.name, c.typedAs, c.role, textOf(c.notes), ...c.aliases));
    const entries = plan.groups.flatMap((g) => g.entries.map((e) => ({ ...e, group: g.name }))).filter((e) => hit(e.name, e.typedAs, e.description, textOf(e.notes)));
    const points = plan.points.filter((p) => hit(p.text));
    const research = plan.research.filter((r) => hit(r.title, r.url, textOf(r.note)));
    const total = chars.length + entries.length + points.length + research.length;
    const row = (key: string, name: string, sub: string, onClick: () => void) => (
        <a
            key={key}
            href="#"
            className="pl-row"
            onClick={(e) => {
                e.preventDefault();
                onClick();
            }}
        >
            <span className="nm">{name}</span>
            <span className="ty" />
            <span className="rl">{sub}</span>
            <span />
            <span />
        </a>
    );

    return (
        <>
            <div className="pl-hd">
                <span className="k-meta">
                    {plural(total, 'result')}
                </span>
            </div>
            {!total && (
                <p className="pl-empty">
                    Nothing called <b>{q}</b>.
                </p>
            )}
            {chars.length > 0 && (
                <>
                    <div className="pl-grp g">
                        <h3>Characters</h3>
                    </div>
                    <div className="pl-rows">{chars.map((c) => row(`c${c.id}`, c.name, c.role, () => go('ch', c.id)))}</div>
                </>
            )}
            {entries.length > 0 && (
                <>
                    <div className="pl-grp g">
                        <h3>World</h3>
                    </div>
                    <div className="pl-rows">{entries.map((e) => row(`e${e.id}`, e.name, e.group, () => go('world', e.id)))}</div>
                </>
            )}
            {points.length > 0 && (
                <>
                    <div className="pl-grp g">
                        <h3>Plot</h3>
                    </div>
                    <div className="pl-rows">{points.map((p) => row(`p${p.id}`, p.text, plan.threads.find((t) => t.id === p.thread)?.name ?? '', () => go('plot')))}</div>
                </>
            )}
            {research.length > 0 && (
                <>
                    <div className="pl-grp g">
                        <h3>Research</h3>
                    </div>
                    <div className="pl-rows">{research.map((r) => row(`r${r.id}`, r.title || 'Untitled', RK[r.kind][1], () => go('res', r.id)))}</div>
                </>
            )}
        </>
    );
}
