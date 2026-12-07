import { Link, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { SavedNote, SaveState, wait } from '../../Components/admin/Controls';
import Cover from '../../Components/admin/Cover';
import { BackSmall, Book } from '../../Components/admin/Icons';
import ChaptersTab, { Contents } from '../../Components/admin/ChaptersTab';
import PlanTab from '../../Components/admin/PlanTab';
import type { Plan } from '../../Components/admin/plan/types';
import AdminLayout from '../../Layouts/AdminLayout';
import { json } from '../../lib/http';
import { prefersReducedMotion } from '../../lib/motion';
import { Tab, Settings, Choices, Saved } from '../../Components/admin/work/types';
import { SettingsForm } from '../../Components/admin/work/SettingsForm';

/**
 * A work's page: its cover and title over Chapters, Plan and Settings. Settings save as she goes ("Saving…", "Saved");
 * a title another work has, or no title, is "Not saved" until it's fixed.
 */
export default function Work({ tab: firstTab, work: initial, choices, contents, plan }: { tab: Tab; work: Settings; choices: Choices; contents: Contents | null; plan: Plan | null }) {
    const [w, setW] = useState(initial);
    const [tab, setTab] = useState<Tab>(firstTab);
    const [save, setSave] = useState<SaveState>('saved');
    /* on the Plan tab the note shows only once something there has been saved (prototype) */
    const [planSaved, setPlanSaved] = useState(false);
    const [title, setTitle] = useState(initial.name);
    const [titleError, setTitleError] = useState('');
    const [series, setSeries] = useState(choices.series);
    const [collections, setCollections] = useState(choices.collections);
    const [reviewers, setReviewers] = useState(choices.reviewers);
    const slug = useRef(initial.slug);
    const timers = useRef<Record<string, number>>({});
    const inFlight = useRef(0);
    const panel = useRef<HTMLElement>(null);

    const single = w.kind === 'story' || w.kind === 'poem' || w.kind === 'essay';
    const novel = w.kind === 'novel';
    const unit = w.kind === 'collection' ? (({ poem: 'Poems', essay: 'Essays' } as Record<string, string>)[w.collectionKind] ?? 'Stories') : single ? 'Writing' : 'Chapters';
    const hasPlan = w.kind !== 'poem';

    /* ---------- saving ---------- */
    async function patch(body: Record<string, unknown>): Promise<Saved | null> {
        inFlight.current++;
        setSave((s) => (s === 'bad' && !('title' in body) ? s : 'saving'));
        const started = Date.now();
        const { status, data } = await json<Saved & { errors: Record<string, string[]> }>('PATCH', `/works/${slug.current}`, body);
        await wait(Math.max(0, (prefersReducedMotion() ? 200 : 700) - (Date.now() - started)));
        inFlight.current--;
        if (status !== 200) {
            if (status === 422 && data.errors?.title) {
                setTitleError(data.errors.title[0]);
            }
            setSave('bad');

            return null;
        }
        if (data.slug && data.slug !== slug.current) {
            slug.current = data.slug;
            router.replace({ url: `/works/${data.slug}?tab=${tab}`, preserveScroll: true, preserveState: true });
        }
        if ('title' in body) {
            setW((cur) => ({ ...cur, title: data.title ?? cur.title, name: data.name ?? cur.name, untitled: data.untitled ?? cur.untitled }));
            /* the sidebar's Writing now shows the name too */
            router.visit(`/works/${slug.current}?tab=${tab}`, { only: ['writingNow'], replace: true, preserveState: true, preserveScroll: true });
        }
        if (data.collections) {
            setCollections(data.collections);
        }
        if (data.reviewers) {
            setReviewers(data.reviewers);
        }
        if (inFlight.current === 0) {
            setSave((s) => (s === 'bad' && titleErrorRef.current ? 'bad' : 'saved'));
        }

        return data as Saved;
    }
    const titleErrorRef = useRef('');
    titleErrorRef.current = titleError;

    const later = (key: string, ms: number, body: Record<string, unknown>) => {
        window.clearTimeout(timers.current[key]);
        timers.current[key] = window.setTimeout(() => patch(body), ms);
    };
    const set = (changes: Partial<Settings>, body?: Record<string, unknown>) => {
        setW((cur) => ({ ...cur, ...changes }));
        if (body) {
            patch(body);
        }
    };

    useEffect(() => () => Object.values(timers.current).forEach((t) => window.clearTimeout(t)), []);

    /* ---------- tabs ---------- */
    function openTab(t: Tab) {
        if (t === tab) {
            return;
        }
        if (t === 'chapters' && single) {
            router.visit(w.writeHref);

            return;
        }
        setTab(t);
        setPlanSaved(false);
        router.replace({ url: `/works/${slug.current}?tab=${t}`, preserveScroll: true, preserveState: true });
    }

    useEffect(() => {
        const el = panel.current;
        if (!el) {
            return;
        }
        el.classList.remove('settle');
        void el.offsetWidth;
        el.classList.add('settle');
    }, [tab]);

    /* ---------- title ---------- */
    function typedTitle(v: string) {
        setTitle(v);
        const clean = v.trim().replace(/\s+/g, ' ');
        window.clearTimeout(timers.current.title);
        if (!clean) {
            /* no title is allowed: the server labels it Untitled #n */
            setTitleError('');
            if (!w.untitled) {
                timers.current.title = window.setTimeout(() => patch({ title: null }), 450);
            }

            return;
        }
        timers.current.title = window.setTimeout(async () => {
            const { data } = await json<{ taken: { title: string } | null }>('GET', `/works/title-taken?title=${encodeURIComponent(clean)}&except=${encodeURIComponent(slug.current)}`);
            if (data.taken) {
                setTitleError(`You already have a work called ${data.taken.title}.`);
                setSave('bad');

                return;
            }
            setTitleError('');
            setW((cur) => ({ ...cur, title: clean, name: clean, untitled: false }));
            patch({ title: clean });
        }, 450);
    }

    const typed = title.trim().replace(/\s+/g, ' ');
    const shownTitle = titleError ? w.title : typed || w.title;
    /* the Untitled #n label is shown, never mistaken for a name */
    const labelOnly = !titleError && !typed && w.untitled;

    return (
        <AdminLayout section="works" title={shownTitle}>
            <Link className="k-back" href="/works">
                <BackSmall />
                Works
            </Link>
            <div className="b-wk">
                <Cover cover={w.cover} title={shownTitle} />
                <div className="tx">
                    <h1 id="wT" className={labelOnly ? 'untitled' : undefined}>
                        {shownTitle}
                    </h1>
                    <div className="row">
                        <nav className="k-wtabs" role="tablist">
                            {([['chapters', unit], ...(hasPlan ? [['plan', 'Plan']] : []), ['settings', 'Settings']] as [Tab, string][]).map(([t, label]) => (
                                <a
                                    key={t}
                                    href={`/works/${slug.current}?tab=${t}`}
                                    role="tab"
                                    aria-selected={tab === t}
                                    className={tab === t ? 'on' : undefined}
                                    onClick={(e) => {
                                        e.preventDefault();
                                        openTab(t);
                                    }}
                                >
                                    {label}
                                </a>
                            ))}
                        </nav>
                        <SavedNote state={save} hidden={tab === 'chapters' || (tab === 'plan' && !planSaved)} />
                    </div>
                </div>
            </div>
            <section className={`wpan${tab === 'chapters' ? ' on' : ''}`} id="p-chapters" role="tabpanel" ref={tab === 'chapters' ? panel : undefined}>
                {contents && (
                    <ChaptersTab
                        work={{
                            slug: slug.current,
                            kind: w.kind,
                            collectionKind: w.collectionKind,
                            headingStyle: w.headingStyle,
                            partWord: w.partWord,
                            partStyle: w.partStyle,
                            showPartNumbers: w.showPartNumbers,
                        }}
                        contents={contents}
                    />
                )}
            </section>
            {hasPlan && (
                <section className={`wpan${tab === 'plan' ? ' on' : ''}`} id="p-plan" role="tabpanel" ref={tab === 'plan' ? panel : undefined}>
                    {plan && (
                        <PlanTab
                            slug={slug.current}
                            kind={w.kind === 'collection' ? 'collection' : w.kind}
                            initial={plan}
                            setSave={(s: SaveState) => (setPlanSaved(true), setSave(s))}
                            parts={{ word: w.partWord, style: w.partStyle, show: w.showPartNumbers }}
                        />
                    )}
                </section>
            )}
            <section className={`wpan${tab === 'settings' ? ' on' : ''}`} id="p-settings" role="tabpanel" ref={tab === 'settings' ? panel : undefined}>
                <SettingsForm
                    w={w}
                    set={set}
                    later={later}
                    patch={patch}
                    title={title}
                    titleError={titleError}
                    typedTitle={typedTitle}
                    series={series}
                    setSeries={setSeries}
                    collections={collections}
                    reviewers={reviewers}
                    setReviewers={setReviewers}
                    choices={choices}
                    slug={slug}
                    setSave={setSave}
                />
            </section>
            {w.inPrint && tab === 'settings' && (
                <a className="k-l sp-wlink" href={w.inPrint.href}>
                    <Book size={15} />
                    <span>{w.inPrint.coming ? 'Coming: stores and pre-order' : 'In print: stores and prices'}</span>
                </a>
            )}
        </AdminLayout>
    );
}
