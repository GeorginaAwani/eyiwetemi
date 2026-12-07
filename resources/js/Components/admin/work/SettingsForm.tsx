import { useEffect, useState } from 'react';
import { FieldError, Unfold } from '../Controls';
import { Chevron } from '../Icons';
import { COLLECTION_KINDS, KINDS } from '../NewWork';
import { prefersReducedMotion } from '../../../lib/motion';
import { CollectionField } from './CollectionField';
import { CoverField } from './CoverField';
import { DeleteField } from './DeleteField';
import { GenreField } from './GenreField';
import { HeadingsField } from './HeadingsField';
import { PartsField } from './PartsField';
import { SeriesField } from './SeriesField';
import { WhoCanSee } from './WhoCanSee';
import { STATUSES, BREAKS } from './options';
import { FormProps } from './types';

export function SettingsForm({ w, set, later, patch, title, titleError, typedTitle, series, setSeries, collections, reviewers, setReviewers, choices, slug, setSave }: FormProps) {
    const single = w.kind === 'story' || w.kind === 'poem' || w.kind === 'essay';
    const novel = w.kind === 'novel';
    const [tocOpen, setTocOpen] = useState(false);
    const [mark, setMark] = useState('ti');

    const toc: [string, string, boolean][] = [
        ['ti', 'Basics', true],
        ['co', 'Cover', true],
        ['ge', 'Genre', novel],
        ['wh', 'Who can see it', true],
        ['se', 'Series', !single],
        ['cl', 'Collection', single],
        ['hd', 'Chapter headings', novel],
        ['pt', 'Parts', novel],
        ['sb', 'Scene breaks', w.kind !== 'poem'],
        ['cn', 'Content notes', true],
    ];
    const shownToc = toc.filter(([, , on]) => on);

    /* contents: the section in view is marked; on phones the contents fold under a button */
    useEffect(() => {
        const spy = () => {
            const seen = shownToc.map(([id]) => document.getElementById('f-' + id)).filter((el): el is HTMLElement => !!el && el.getBoundingClientRect().top < window.innerHeight * 0.4);
            setMark(seen.length ? seen[seen.length - 1].id.slice(2) : 'ti');
        };
        window.addEventListener('scroll', spy, { passive: true });

        return () => window.removeEventListener('scroll', spy);
    });

    function go(id: string) {
        const el = document.getElementById('f-' + id);
        if (!el) {
            return;
        }
        el.scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth', block: 'start' });
        setTocOpen(false);
        window.setTimeout(() => el.querySelector<HTMLElement>('input:not([type=radio]):not([type=checkbox]),textarea,.k-sbtn')?.focus({ preventScroll: true }), prefersReducedMotion() ? 0 : 500);
    }

    const tocLinks = shownToc.map(([id, label]) => (
        <a
            key={id}
            href={'#f-' + id}
            className={mark === id ? 'on' : undefined}
            onClick={(e) => {
                e.preventDefault();
                go(id);
            }}
        >
            {label}
        </a>
    ));

    return (
        <>
            <button className="b-toc-ph" type="button" aria-expanded={tocOpen} onClick={() => setTocOpen(!tocOpen)}>
                <span>{shownToc.find(([id]) => id === mark)?.[1] ?? 'Basics'}</span>
                <Chevron />
            </button>
            <div className={`tocf${tocOpen ? ' open' : ''}`}>{tocLinks}</div>
            <div className="b-set">
                <nav className="b-toc" aria-label="Settings">
                    {tocLinks}
                </nav>
                <form className="b-form" id="sf" noValidate onSubmit={(e) => e.preventDefault()}>
                    <div className="k-f" id="f-ti">
                        <label className="k-fl" htmlFor="ti">
                            Title
                        </label>
                        <span className={`k-in${titleError ? ' bad' : ''}`}>
                            <input id="ti" autoComplete="off" spellCheck={false} placeholder={w.untitled ? w.title : 'Untitled'} value={title} onChange={(e) => typedTitle(e.target.value)} />
                        </span>
                        <FieldError message={titleError} />
                    </div>

                    <div className="k-f" id="f-ki">
                        <span className="k-fl" id="l-ki">
                            Kind
                        </span>
                        <div className="k-pills" role="radiogroup" aria-labelledby="l-ki">
                            {KINDS.map(([v, label]) => (
                                <label className="k-pill" key={v}>
                                    <input
                                        type="radio"
                                        name="kind"
                                        value={v}
                                        checked={w.kind === v}
                                        onChange={() =>
                                            set(
                                                { kind: v, ...(v === 'story' || v === 'poem' || v === 'essay' ? { seriesId: null } : { collectionId: null }) },
                                                { kind: v, collection_kind: v === 'collection' ? w.collectionKind : null },
                                            )
                                        }
                                    />
                                    <span>{label}</span>
                                </label>
                            ))}
                        </div>
                    </div>
                    <Unfold show={w.kind === 'collection'} id="kckU">
                        <div className="k-f w-of" id="f-ck">
                            <span className="k-fl" id="l-ck">
                                Of
                            </span>
                            <div className="k-pills" role="radiogroup" aria-labelledby="l-ck">
                                {COLLECTION_KINDS.map(([v, label]) => (
                                    <label className="k-pill" key={v}>
                                        <input type="radio" name="kck" value={v} checked={w.collectionKind === v} onChange={() => set({ collectionKind: v }, { collection_kind: v })} />
                                        <span>{label}</span>
                                    </label>
                                ))}
                            </div>
                        </div>
                    </Unfold>

                    <div className="k-f" id="f-de">
                        <label className="k-fl" htmlFor="de">
                            Description
                        </label>
                        <span className="k-in k-ta">
                            <textarea
                                id="de"
                                rows={2}
                                placeholder="A line or two for the work page"
                                value={w.description}
                                onChange={(e) => {
                                    set({ description: e.target.value });
                                    later('description', 500, { description: e.target.value });
                                }}
                            />
                        </span>
                    </div>

                    <CoverField w={w} set={set} slug={slug} setSave={setSave} />

                    {novel && <GenreField w={w} set={set} suggestions={choices.genres} />}

                    <div className="k-f" id="f-st">
                        <span className="k-fl" id="l-st">
                            Status
                        </span>
                        <div className="k-pills" role="radiogroup" aria-labelledby="l-st">
                            {STATUSES.map(([v, label]) => (
                                <label className="k-pill" key={v}>
                                    <input type="radio" name="status" value={v} checked={w.status === v} onChange={() => set({ status: v }, { status: v })} />
                                    <span>{label}</span>
                                </label>
                            ))}
                        </div>
                    </div>

                    <WhoCanSee w={w} set={set} patch={patch} reviewers={reviewers} setReviewers={setReviewers} people={choices.people} slug={slug} setSave={setSave} />

                    {!single && <SeriesField w={w} set={set} series={series} setSeries={setSeries} setSave={setSave} />}
                    {single && <CollectionField w={w} set={set} patch={patch} collections={collections} />}

                    {novel && <HeadingsField w={w} set={set} />}
                    {novel && <PartsField w={w} set={set} later={later} />}

                    {w.kind !== 'poem' && (
                        <div className="k-f" id="f-sb">
                            <span className="k-fl" id="l-sb">
                                Scene breaks
                            </span>
                            <div className="k-tiles sbt" role="radiogroup" aria-labelledby="l-sb">
                                {BREAKS.map(([v, label, look]) => (
                                    <label className="k-tile" key={v}>
                                        <input type="radio" name="sb" value={v} aria-label={label} checked={w.sceneBreak === v} onChange={() => set({ sceneBreak: v }, { scene_break: v })} />
                                        <span>{look}</span>
                                    </label>
                                ))}
                            </div>
                        </div>
                    )}

                    <div className="k-f" id="f-cn">
                        <label className="k-fl" htmlFor="cn">
                            Content notes
                        </label>
                        <span className="k-in">
                            <input
                                id="cn"
                                placeholder="Optional, shown before a reader starts"
                                autoComplete="off"
                                value={w.contentNotes}
                                onChange={(e) => {
                                    set({ contentNotes: e.target.value });
                                    later('content_notes', 500, { content_notes: e.target.value });
                                }}
                            />
                        </span>
                    </div>

                    <DeleteField w={w} slug={slug} />
                </form>
            </div>
        </>
    );
}
