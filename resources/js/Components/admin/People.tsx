import "../../../css/admin/works.css";
import "../../../css/admin/plan.css";
import "../../../css/admin/people.css";
import "../../../css/admin/newsletter.css";
import { FormEvent, KeyboardEvent, ReactNode, useEffect, useRef, useState } from 'react';
import { inertWhen } from '../../lib/dom';
import { json } from '../../lib/http';
import { prefersReducedMotion } from '../../lib/motion';
import { bloomStyle } from '../site/Bloom';
import { FieldError } from './Controls';
import Cover from './Cover';
import { CoverData } from '../../types/works';
import { Ring, Heart, EyeOffSoft, EyeSoft, Forward, Launch, Reply, Check, Close, PenOutline, CloudSlash, Envelope, Undo, AlertDot, Chevron, Plus, Bubble, Search, Saved, Globe, People, Lock } from './Icons';

/** The icons of the Comments and Reviewers pages (the prototype's set). */
export const PI = {
    heart: <Heart size={17} />,
    eyeoff: (s = 17) => <EyeOffSoft size={s} />,
    eye: <EyeSoft />,
    send: <Forward />,
    ext: <Launch />,
    reply: <Reply />,
    check: (s = 17) => <Check size={s} />,
    x: (s = 17, w = 1.8) => <Close size={s} width={w} />,
    pen: <PenOutline size={16} />,
    cloud: <CloudSlash />,
    mail: <Envelope />,
    undo: <Undo size={17} />,
    alert: <AlertDot size={16} />,
    chev: (s = 18) => <Chevron size={s} />,
    plus: (s = 17, w = 1.8) => <Plus size={s} width={w} />,
    chat: (s = 15) => <Bubble size={s} />,
    search: <Search />,
    tick: (s = 14, w = 2.6) => <Saved size={s} width={w} />,
    globe: <Globe size={15} width={1.8} />,
    people: <People size={15} />,
    lock: <Lock size={15} />,
};

/** A profile photo: the reader's Bloom, or hers (her photo with the rose ring). */
export function Av({ seed, size, photo, me = false }: { seed: string; size: number; photo?: string | null; me?: boolean }) {
    if (me) {
        return <span className="cv me" style={{ width: size, height: size, ...(photo ? { backgroundImage: `url(${photo})` } : bloomStyle(seed, size)) }} aria-hidden="true" />;
    }

    return <span className="cv" style={{ ...bloomStyle(seed, size), width: size, height: size }} aria-hidden="true" />;
}

export type WorkChoice = { slug: string; title: string; sub: string; visibility: 'public' | 'reviewers' | 'private'; cover: CoverData };

const VIS: Record<WorkChoice['visibility'], [ReactNode, string]> = { public: [PI.globe, 'Public'], reviewers: [PI.people, 'Reviewers'], private: [PI.lock, 'Private'] };

/**
 * "Works they can see": a checkbox row per work. A private work shows it will open to reviewers once ticked.
 */
export function WorkPicks({ works, picked, onToggle, labelledBy, className = '', filter = '' }: { works: WorkChoice[]; picked: Set<string>; onToggle: (slug: string, on: boolean) => void; labelledBy: string; className?: string; filter?: string }) {
    const f = filter.trim().toLowerCase();

    return (
        <div className={`cm-wks ${className}`.trim()} role="group" aria-labelledby={labelledBy}>
            {works.map((w) => {
                const on = picked.has(w.slug);
                const vis = w.visibility === 'private' && on ? 'reviewers' : w.visibility;

                return (
                    <label key={w.slug} className={`ad-cb cm-wk${on ? ' on' : ''}`} hidden={!!f && !w.title.toLowerCase().includes(f)}>
                        <input type="checkbox" checked={on} onChange={(e) => onToggle(w.slug, e.target.checked)} />
                        <span className="ad-box">{PI.tick()}</span>
                        <Cover cover={w.cover} title={w.title} style={{ width: 24, height: 36 }} />
                        <span className="nm">
                            <b>{w.title}</b>
                            <span>{w.sub}</span>
                        </span>
                        <span className="vi pp-vi" key={vis} title={VIS[vis][1]}>
                            {VIS[vis][0]}
                        </span>
                    </label>
                );
            })}
        </div>
    );
}

export type Person = {
    key: string;
    kind: 'user' | 'invite';
    id: number;
    name: string;
    email: string;
    seed: string;
    works: string[];
    comments: number;
    last: string;
    state: 'on' | 'invited' | 'expired';
    days: number | null;
    note: string | null;
};

const OPEN = 'admin:invite';
export const INVITED = 'admin:invited';

/** Open the Invite a reviewer dialog, optionally with an email and works already filled in. */
export const openInvite = (pre: { email?: string; works?: string[] } = {}) => window.dispatchEvent(new CustomEvent(OPEN, { detail: pre }));

const EMAIL = /^[^@\s]+@[^@\s]+\.[^@\s]+$/;

/**
 * Invite a reviewer: name, email, the works they can see and an optional note. Sent, it says so and offers another.
 */
export function InviteDialog() {
    const [on, setOn] = useState(false);
    const [works, setWorks] = useState<WorkChoice[]>([]);
    const [name, setName] = useState('');
    const [email, setEmail] = useState('');
    const [note, setNote] = useState('');
    const [picked, setPicked] = useState<Set<string>>(new Set());
    const [find, setFind] = useState('');
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(false);
    const [sent, setSent] = useState('');
    const dialog = useRef<HTMLDivElement>(null);
    const nameInput = useRef<HTMLInputElement>(null);
    const emailBox = useRef<HTMLSpanElement>(null);
    const lastFocus = useRef<HTMLElement | null>(null);

    function reset(pre: { email?: string; works?: string[] }) {
        setName('');
        setEmail(pre.email ?? '');
        setNote('');
        setPicked(new Set(pre.works ?? []));
        setFind('');
        setError('');
        setSent('');
        window.setTimeout(() => nameInput.current?.focus(), prefersReducedMotion() ? 0 : 200);
    }

    useEffect(() => {
        const open = async (e: Event) => {
            lastFocus.current = document.activeElement as HTMLElement;
            reset((e as CustomEvent).detail ?? {});
            setOn(true);
            const { data } = await json<{ works: WorkChoice[] }>('GET', '/reviewers/works');
            setWorks(data.works ?? []);
        };
        window.addEventListener(OPEN, open);

        return () => window.removeEventListener(OPEN, open);
    }, []);

    function close() {
        setOn(false);
        lastFocus.current?.focus?.();
    }

    useEffect(() => {
        if (!on) {
            return;
        }
        const esc = (e: globalThis.KeyboardEvent) => {
            if (e.key === 'Escape' && !e.defaultPrevented) {
                close();
            }
        };
        document.addEventListener('keydown', esc);

        return () => document.removeEventListener('keydown', esc);
    }, [on]);

    function trap(e: KeyboardEvent) {
        if (e.key !== 'Tab' || !dialog.current) {
            return;
        }
        const f = [...dialog.current.querySelectorAll<HTMLElement>('button:not(:disabled),input,textarea,a[href]')].filter((x) => x.offsetParent && !x.closest('[inert],[hidden]'));
        if (e.shiftKey && document.activeElement === f[0]) {
            e.preventDefault();
            f[f.length - 1].focus();
        } else if (!e.shiftKey && document.activeElement === f[f.length - 1]) {
            e.preventDefault();
            f[0].focus();
        }
    }

    const ready = name.trim() !== '' && EMAIL.test(email.trim()) && picked.size > 0 && !busy;

    async function submit(e: FormEvent) {
        e.preventDefault();
        if (!ready) {
            return;
        }
        setBusy(true);
        const { status, data } = await json<{ person: Person; errors: Record<string, string[]>; message: string }>('POST', '/reviewers/invites', {
            name: name.trim(),
            email: email.trim(),
            works: [...picked],
            note: note.trim() || null,
        });
        setBusy(false);
        if (status === 201 && data.person) {
            window.dispatchEvent(new CustomEvent(INVITED, { detail: data.person }));
            setSent(name.trim().replace(/\s+/g, ' ').split(' ')[0]);
            window.setTimeout(() => dialog.current?.querySelector<HTMLElement>('[data-done]')?.focus(), 0);

            return;
        }
        const errors = data.errors ?? {};
        setError(errors.email?.[0] ?? Object.values(errors)[0]?.[0] ?? data.message ?? 'That didn’t send. Try again.');
        if (!prefersReducedMotion()) {
            emailBox.current?.animate([{ transform: 'translateX(0)' }, { transform: 'translateX(-6px)' }, { transform: 'translateX(5px)' }, { transform: 'translateX(0)' }], { duration: 320 });
        }
    }

    return (
        <>
            <div className={`k-scrim${on ? ' on' : ''}`} onClick={close} />
            <div className={`b-dlg pp-dlg${on ? ' on' : ''}`} id="ppIv" role="dialog" aria-modal="true" aria-labelledby="ppIvH" ref={dialog} onKeyDown={trap} {...inertWhen(!on)}>
                <button className="ad-ic x" type="button" aria-label="Close" onClick={close}>
                    {PI.x(20)}
                </button>
                {sent ? (
                    <div className="pp-done" key="sent">
                        <h2 id="ppIvH">Invite sent</h2>
                        <p className="cm-ok">
                            {PI.tick(20, 2)}
                            <span>{sent} gets an email now. You’ll see them as Invited until they join.</span>
                        </p>
                        <div className="acts">
                            <button className="k-btn" type="button" data-done onClick={close}>
                                <span>Done</span>
                            </button>
                            <button className="w-act" type="button" onClick={() => reset({})}>
                                Invite someone else
                            </button>
                        </div>
                    </div>
                ) : (
                    <>
                        <h2 id="ppIvH">Invite a reviewer</h2>
                        <form onSubmit={submit} noValidate>
                            <div className="k-f">
                                <label className="k-fl" htmlFor="ppIvM">
                                    Name
                                </label>
                                <span className="k-in">
                                    <input id="ppIvM" ref={nameInput} autoComplete="off" spellCheck={false} value={name} onChange={(e) => setName(e.target.value)} />
                                </span>
                            </div>
                            <div className="k-f">
                                <label className="k-fl" htmlFor="ppIvE">
                                    Email
                                </label>
                                <span className={`k-in${error ? ' bad' : ''}`} ref={emailBox}>
                                    <input
                                        id="ppIvE"
                                        type="email"
                                        autoComplete="off"
                                        spellCheck={false}
                                        value={email}
                                        onChange={(e) => {
                                            setEmail(e.target.value);
                                            setError('');
                                        }}
                                    />
                                </span>
                                <FieldError message={error} />
                            </div>
                            <div className="k-f">
                                <span className="k-fl" id="ppIvWL">
                                    Works they can see
                                </span>
                                {works.length > 8 && (
                                    <label className="k-search pp-wq" htmlFor="ppIvQ">
                                        {PI.search}
                                        <input id="ppIvQ" type="search" placeholder="Find a work" autoComplete="off" value={find} onChange={(e) => setFind(e.target.value)} />
                                    </label>
                                )}
                                <WorkPicks
                                    works={works}
                                    picked={picked}
                                    filter={find}
                                    labelledBy="ppIvWL"
                                    className="dlg"
                                    onToggle={(slug, add) => {
                                        const next = new Set(picked);
                                        if (add) {
                                            next.add(slug);
                                        } else {
                                            next.delete(slug);
                                        }
                                        setPicked(next);
                                    }}
                                />
                            </div>
                            <div className="k-f">
                                <label className="k-fl" htmlFor="ppIvN">
                                    A note
                                </label>
                                <span className="k-in ta">
                                    <textarea
                                        id="ppIvN"
                                        rows={1}
                                        placeholder="Optional"
                                        value={note}
                                        onChange={(e) => {
                                            setNote(e.target.value);
                                            e.target.style.height = 'auto';
                                            e.target.style.height = e.target.scrollHeight + 'px';
                                        }}
                                    />
                                </span>
                            </div>
                            <div className="acts">
                                <button className={`k-btn${busy ? ' busy' : ''}`} type="submit" disabled={!ready}>
                                    <span>Send invite</span>
                                    <Ring />
                                </button>
                                <button className="w-act" type="button" onClick={close}>
                                    Cancel
                                </button>
                            </div>
                        </form>
                    </>
                )}
            </div>
        </>
    );
}
