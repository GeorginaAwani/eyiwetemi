import "../../../../css/admin/works.css";
import "../../../../css/admin/plan.css";
import "../../../../css/admin/people.css";
import "../../../../css/admin/newsletter.css";
import "../../../../css/admin/site.css";
import { Link } from '@inertiajs/react';
import { CSSProperties, useEffect, useRef, useState } from 'react';
import { loading, SaveState, Unfold, wait } from '../Controls';
import { Close, FACT_ICONS, Globe, Plus, Ring } from '../Icons';
import { bloomStyle } from '../../site/Bloom';
import { INVITED, openInvite, Person as Invited, PI } from '../People';
import { json } from '../../../lib/http';
import { prefersReducedMotion } from '../../../lib/motion';
import { pluralWord } from '../../../lib/text';
import { VIS, names } from './options';
import { Reviewer, Person, Settings, FormProps } from './types';

/* ---------------------------------------------------------------- who can see it + reviewers */
export function WhoCanSee({
    w,
    set,
    patch,
    reviewers,
    setReviewers,
    people,
    slug,
    setSave,
}: {
    w: Settings;
    set: FormProps['set'];
    patch: FormProps['patch'];
    reviewers: Reviewer[];
    setReviewers: (r: Reviewer[]) => void;
    people: Person[];
    slug: { current: string };
    setSave: (s: SaveState) => void;
}) {
    const [asking, setAsking] = useState<'' | 'private' | 'public'>('');
    const [busy, setBusy] = useState(false);
    const shown = asking || w.visibility;
    const single = w.kind === 'story' || w.kind === 'poem' || w.kind === 'essay';
    const unitWord = w.kind === 'collection' ? (({ poem: 'poem', essay: 'essay' } as Record<string, string>)[w.collectionKind] ?? 'story') : 'chapter';
    const plural = (n: number) => pluralWord(n, unitWord, unitWord === 'story' ? 'stories' : unitWord + 's');

    function publicText(): string {
        const { live, drafts, ever } = w.published;
        if (single) {
            return ever ? 'Readers will see it.' : 'Readers will see it once it’s published.';
        }
        if (!live) {
            return `Nothing is published yet. Readers will see ${plural(2)} as you publish them.`;
        }

        return (
            `Readers will see ${live === 1 ? `${unitWord} 1` : `${live} published ${plural(live)}`}.` +
            (drafts ? ` ${drafts === 1 ? `One ${unitWord} stays a draft.` : `${drafts} ${plural(drafts)} stay drafts.`}` : '')
        );
    }

    function choose(v: Settings['visibility']) {
        if (v === w.visibility) {
            setAsking('');

            return;
        }
        if (v === 'private' && reviewers.length) {
            setAsking('private');
            window.setTimeout(() => document.getElementById('rvPNo')?.focus(), prefersReducedMotion() ? 0 : 200);

            return;
        }
        if (v === 'public') {
            setAsking('public');

            return;
        }
        setAsking('');
        set({ visibility: v }, { visibility: v });
    }

    async function confirm(v: 'private' | 'public') {
        setBusy(true);
        loading(true);
        const saved = await patch({ visibility: v });
        setBusy(false);
        loading(false);
        if (saved) {
            set({ visibility: v });
            if (v === 'private') {
                setReviewers([]);
            }
        }
        setAsking('');
    }

    return (
        <div className="k-f" id="f-wh">
            <span className="k-fl" id="l-wh">
                Who can see it
            </span>
            <div className="k-vis" role="radiogroup" aria-labelledby="l-wh">
                {VIS.map(([v, icon, label, note]) => (
                    <div key={v} className={`k-vrow${shown === v ? ' on' : ''}`} data-v={v}>
                        <label className="k-radio">
                            <input type="radio" name="vis" value={v} checked={(asking === 'private' ? w.visibility : shown) === v} onChange={() => choose(v)} />
                            <span className="k-dot" />
                            <span className="k-vi">{FACT_ICONS[icon]}</span>
                            <span className="k-vt">
                                <b>{label}</b>
                                <small>{note}</small>
                            </span>
                        </label>
                        {v === 'private' && (
                            <Unfold show={asking === 'private'} id="rvPU">
                                <div className="k-conf">
                                    <p>
                                        {names(reviewers)} {reviewers.length > 1 ? 'lose' : 'loses'} access. {reviewers.length > 1 ? 'Their' : 'The'} comments stay with you.
                                    </p>
                                    <div className="acts">
                                        <button className={`k-btn sm${busy ? ' busy' : ''}`} type="button" aria-busy={busy} onClick={() => confirm('private')}>
                                            <span>Make it private</span>
                                            <Ring />
                                        </button>
                                        <button className="w-act" type="button" id="rvPNo" onClick={() => setAsking('')}>
                                            Cancel
                                        </button>
                                    </div>
                                </div>
                            </Unfold>
                        )}
                        {v === 'public' && (
                            <Unfold show={asking === 'public'} id="pubU">
                                <div className="k-conf">
                                    <p>{publicText()}</p>
                                    <div className="acts">
                                        <button className={`k-btn sm${busy ? ' busy' : ''}`} type="button" aria-busy={busy} onClick={() => confirm('public')}>
                                            <Globe />
                                            <span>Make it public</span>
                                            <Ring />
                                        </button>
                                        <button className="k-l" type="button" onClick={() => setAsking('')}>
                                            <span>Cancel</span>
                                        </button>
                                    </div>
                                </div>
                            </Unfold>
                        )}
                    </div>
                ))}
                <Unfold show={w.visibility !== 'private'} id="rvU">
                    <ReviewersField w={w} reviewers={reviewers} setReviewers={setReviewers} people={people} slug={slug} setSave={setSave} />
                </Unfold>
            </div>
        </div>
    );
}

function ReviewersField({
    w,
    reviewers,
    setReviewers,
    people,
    slug,
    setSave,
}: {
    w: Settings;
    reviewers: Reviewer[];
    setReviewers: (r: Reviewer[]) => void;
    people: Person[];
    slug: { current: string };
    setSave: (s: SaveState) => void;
}) {
    const [adding, setAdding] = useState(false);
    const [query, setQuery] = useState('');
    const [act, setAct] = useState(0);
    const [focused, setFocused] = useState(false);
    const [leaving, setLeaving] = useState('');
    const [fresh, setFresh] = useState(0);
    const input = useRef<HTMLInputElement>(null);
    const addButton = useRef<HTMLButtonElement>(null);

    const have = new Set(reviewers.filter((r) => r.kind === 'user').map((r) => r.id));
    const q = query.trim().toLowerCase();
    const found = people.filter((p) => !have.has(p.id) && (!q || `${p.name} ${p.email}`.toLowerCase().includes(q))).slice(0, 6);
    /* a new email offers an invite (the Invite a reviewer dialog, with this work ticked) */
    const invite = /^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(query.trim()) && !people.some((p) => p.email.toLowerCase() === q) ? query.trim() : '';
    const options: (Person | { invite: string })[] = invite ? [...found, { invite }] : found;

    /* someone invited from here shows as Invited */
    useEffect(() => {
        const added = (e: Event) => {
            const p = (e as CustomEvent<Invited>).detail;
            if (p.works.includes(slug.current)) {
                setReviewers([...reviewers, { kind: p.kind, id: p.id, name: p.name, seed: p.seed, state: p.state }]);
            }
        };
        window.addEventListener(INVITED, added);

        return () => window.removeEventListener(INVITED, added);
    }, [reviewers]);

    useEffect(() => {
        if (adding) {
            input.current?.focus();
        }
    }, [adding]);

    async function send(method: 'POST' | 'DELETE', url: string, body?: Record<string, unknown>) {
        setSave('saving');
        const { status, data } = await json<{ reviewers: Reviewer[] }>(method, url, body);
        if (status !== 200 || !data.reviewers) {
            setSave('bad');

            return;
        }
        setReviewers(data.reviewers);
        setSave('saved');
    }

    async function pick(p: Person | { invite: string } | undefined) {
        if (!p) {
            return;
        }
        if ('invite' in p) {
            setAdding(false);
            setQuery('');
            openInvite({ email: p.invite, works: [slug.current] });

            return;
        }
        setAdding(false);
        setQuery('');
        setFresh(p.id);
        await send('POST', `/works/${slug.current}/reviewers`, { user_id: p.id });
        window.setTimeout(() => addButton.current?.focus(), 0);
    }

    async function remove(r: Reviewer) {
        setLeaving(`${r.kind}${r.id}`);
        await wait(prefersReducedMotion() ? 0 : 220);
        await send('DELETE', `/works/${slug.current}/reviewers/${r.kind}/${r.id}`);
        setLeaving('');
        window.setTimeout(() => addButton.current?.focus(), 20);
    }

    return (
        <div className="k-f rv-f" id="rvF">
            <span className="k-fl" id="rvL">
                Reviewers
            </span>
            <div className="rv-chips" id="rvC" role="group" aria-labelledby="rvL">
                {reviewers.map((r) => (
                    <span
                        key={`${r.kind}${r.id}`}
                        className={`rv-chip${r.state !== 'on' ? ' pend' : ''}${r.kind === 'user' && r.id === fresh ? ' hi' : ''}`}
                        style={leaving === `${r.kind}${r.id}` ? ({ opacity: 0, transform: 'scale(.92)' } as CSSProperties) : undefined}
                    >
                        <span className="cv" style={{ ...bloomStyle(r.seed, 28) }} aria-hidden="true" />
                        <span>{r.name}</span>
                        {r.state !== 'on' && <small>{r.state === 'expired' ? 'Expired' : 'Invited'}</small>}
                        <button className="ad-ic" type="button" aria-label={`Remove ${r.name} from this work`} onClick={() => remove(r)}>
                            <Close size={14} />
                        </button>
                    </span>
                ))}
                <span className="rv-add" id="rvA">
                    {adding ? (
                        <span className={`k-select k-combo rv-combo${focused && options.length ? ' open' : ''}`}>
                            <span className="k-in sm">
                                <input
                                    id="rvI"
                                    ref={input}
                                    role="combobox"
                                    aria-autocomplete="list"
                                    aria-expanded={focused && options.length > 0}
                                    aria-controls="rvLB"
                                    aria-activedescendant={options.length ? `rvO${act}` : undefined}
                                    aria-label="Add a reviewer"
                                    placeholder="Name or email"
                                    autoComplete="off"
                                    spellCheck={false}
                                    value={query}
                                    onFocus={() => setFocused(true)}
                                    onChange={(e) => {
                                        setQuery(e.target.value);
                                        setAct(0);
                                    }}
                                    onBlur={() =>
                                        window.setTimeout(() => {
                                            setFocused(false);
                                            if (document.activeElement !== input.current && !query) {
                                                setAdding(false);
                                            }
                                        }, 150)
                                    }
                                    onKeyDown={(e) => {
                                        if (e.key === 'ArrowDown') {
                                            e.preventDefault();
                                            setAct(Math.min(options.length - 1, act + 1));
                                        } else if (e.key === 'ArrowUp') {
                                            e.preventDefault();
                                            setAct(Math.max(0, act - 1));
                                        } else if (e.key === 'Enter') {
                                            e.preventDefault();
                                            pick(options[act]);
                                        } else if (e.key === 'Escape') {
                                            e.preventDefault();
                                            e.stopPropagation();
                                            setAdding(false);
                                            setQuery('');
                                            window.setTimeout(() => addButton.current?.focus(), 0);
                                        }
                                    }}
                                />
                            </span>
                            <div className="k-lb" role="listbox" id="rvLB" onMouseDown={(e) => e.preventDefault()}>
                                {options.map((p, i) => (
                                    <div
                                        key={'invite' in p ? 'inv' : p.id}
                                        role="option"
                                        id={`rvO${i}`}
                                        className={`rv-o${i === act ? ' act' : ''}`}
                                        aria-selected={false}
                                        onMouseMove={() => setAct(i)}
                                        onClick={() => pick(p)}
                                    >
                                        {'invite' in p ? PI.mail : <span className="cv" style={{ ...bloomStyle(p.seed, 24) }} aria-hidden="true" />}
                                        <span>{'invite' in p ? `Invite ${p.invite}` : p.name}</span>
                                    </div>
                                ))}
                            </div>
                        </span>
                    ) : (
                        <button className="k-l" type="button" id="rvAB" ref={addButton} onClick={() => setAdding(true)}>
                            <Plus />
                            <span>Add a reviewer</span>
                        </button>
                    )}
                </span>
            </div>
            <p className="rv-note" id="rvN" hidden={w.visibility !== 'public'}>
                Readers see published chapters. Reviewers leave notes only you can see.
            </p>
            <div className="rv-foot">
                <Link className="k-l" href="/reviewers">
                    <span>All reviewers</span>
                </Link>
            </div>
        </div>
    );
}
