import "../../../../css/admin/notes.css";
import "../../../../css/admin/site.css";
import { CSSProperties, KeyboardEvent as ReactKeyboardEvent, ReactNode, RefObject, useEffect, useRef } from 'react';
import { flushSync } from 'react-dom';
import { CoverData } from '../../../types/works';
import { after, EASE } from '../notes/lines';
import { prefersReducedMotion as RM } from '../../../lib/motion';
import { Chevron, Close, Tick, Saved, Pen, History, GripDots, BookSpine, DeskTable, Sheet, QuoteMark, Plus, Upload, Crop, Undo, Minus, Broken, Clock, Website, ExternalArrow, Calendar, Search, Pin, Sun, PhotoKit, Chain, Dot } from '../Icons';

/* The Site pages' shared pieces (prototype 2g): icons, a row that unfolds into a card, typing areas, drag to reorder. */

/* ------------------------------------------------------------------ data */
export type PageKey = 'about' | 'in_print' | 'privacy' | 'terms';
export type Version = {
    id: number;
    at: string;
    changes: string;
    matters: boolean;
};
export type Page<T = Record<string, unknown>> = {
    draft: T;
    live: T | null;
    savedAt: string | null;
    publishedAt: string | null;
    versions: Version[];
};
export type Work = {
    slug: string;
    title: string;
    kind: string;
    color: string | null;
    image: string | null;
    public: boolean;
    desc?: string;
};
export type Money = { amount: number; currency: string } | null;

export type About = {
    image: number | null;
    hello: { heading: string; paragraphs: string[] };
    sections: {
        id: string;
        heading: string;
        paragraphs: {
            text: string;
            margin_note: string | null;
            pull_quote: boolean;
        }[];
    }[];
    books: string;
    home: { quote: string; line: string };
};
export type Store = {
    store: string;
    price: Money;
    url: string | null;
    ok: boolean;
};
export type Book = {
    slug: string;
    title: string;
    kind: string;
    cover: string;
    formats: { format: string; stores: Store[] }[];
};
export type Coming = {
    slug: string;
    title: string;
    kind: string;
    cover: string;
    when: string;
    out: { d: string; m: string; y: string } | null;
    mode: 'pre' | 'follow';
    store: string;
    price: Money;
    url: string | null;
};
export type Reading = {
    id: string;
    title: string;
    starts_at: string;
    place: string;
    online: boolean;
    url: string | null;
    cancelled: boolean;
};
export type InPrint = { books: Book[]; coming: Coming[]; events: Reading[] };
export type DocSection = { id: string; heading: string; html: string };
export type Doc = {
    updated_on: string;
    sections: DocSection[];
    change: { on: string; line: string; ids: string[] } | null;
};

export const clone = <T,>(o: T): T => JSON.parse(JSON.stringify(o)) as T;
export const same = (a: unknown, b: unknown) => JSON.stringify(a) === JSON.stringify(b);
export const pad = (n: number | string) => String(n).padStart(2, '0');
export const newId = (p: string) => p + Date.now().toString(36) + Math.floor(Math.random() * 36).toString(36);

/** A work's cover for a row: its picture, else its colour. */
export function coverOf(w: { image?: string | null; color?: string | null; cover?: string }): CoverData {
    return {
        src: w.image ?? null,
        color: w.color ?? w.cover ?? '#C46F8A',
        dark: true,
    };
}
export function Cov({ w, width, ratio = 1.5 }: { w: { image?: string | null; color?: string | null; cover?: string }; width: number; ratio?: number }) {
    const st: CSSProperties = { width, height: Math.round(width * ratio) };
    const c = coverOf(w);

    return c.src ? (
        <span className="k-cov sp-cv" style={st}>
            <img src={c.src} alt="" />
        </span>
    ) : (
        <span className="k-cov sp-cv" style={{ ...st, background: c.color }} />
    );
}

/* ------------------------------------------------------------------ money: she types "8,500", the site keeps kobo */
export const CURS: [string, string][] = [
    ['NGN', '₦'],
    ['GBP', '£'],
    ['USD', '$'],
    ['EUR', '€'],
];
export const SYM = Object.fromEntries(CURS) as Record<string, string>;
export function priceText(p: Money): string {
    if (!p) {
        return '';
    }

    return p.currency === 'NGN'
        ? Math.round(p.amount / 100).toLocaleString('en-US')
        : (p.amount / 100).toLocaleString('en-US', {
              minimumFractionDigits: 2,
              maximumFractionDigits: 2,
          });
}
export function priceOf(text: string, currency: string): Money {
    const v = parseFloat(text.replace(/,/g, ''));

    return text.trim() === '' || Number.isNaN(v) ? null : { amount: Math.round(v * 100), currency };
}
/** The lowest naira price, else the first store's: "₦8,500". */
export function fromPrice(stores: Store[]): string {
    const priced = stores.filter((s) => s.price && s.price.amount > 0);
    if (!priced.length) {
        return '';
    }
    const ng = priced.filter((s) => s.price!.currency === 'NGN');
    const b = ng.length ? ng.reduce((a, c) => (c.price!.amount < a.price!.amount ? c : a)) : priced[0];

    return SYM[b.price!.currency] + priceText(b.price);
}

/* a web address (or, for links in text, an email or a page here) */
export const isLink = (v: string, inText = false) =>
    /^(https?:\/\/)?([a-z0-9-]+\.)+[a-z]{2,}(:\d+)?([/?#]\S*)?$/i.test(v) || (inText && (/^(mailto:)?[^\s@/]+@[^\s@]+\.[a-z]{2,}$/i.test(v) || /^\/[\w\-/#]*$/.test(v)));
export const fullUrl = (v: string) => (v.trim() === '' ? null : /^https?:\/\//i.test(v.trim()) ? v.trim() : 'https://' + v.trim());
export const bareUrl = (v: string | null) => (v ?? '').replace(/^https?:\/\//i, '');

/* ------------------------------------------------------------------ icons (the site's set, by name) */
export const I = {
    chev16: <Chevron size={16} />,
    chev18: <Chevron />,
    x14: <Close size={14} />,
    x15: <Close size={15} />,
    x16: <Close size={16} />,
    x18: <Close size={18} />,
    tick13: <Tick size={13} width={2.6} />,
    tick15: <Saved />,
    pen14: <Pen size={14} width={1.8} />,
    pen15: <Pen size={15} width={1.8} />,
    pen17: <Pen size={17} width={1.8} />,
    hist14: <History size={14} />,
    hist15: <History />,
    hist17: <History size={17} />,
    grip15: <GripDots />,
    book15: <BookSpine />,
    book17: <BookSpine size={17} />,
    desk17: <DeskTable />,
    note17: <Sheet size={17} />,
    quote15: <QuoteMark />,
    plus15: <Plus size={15} width={2} />,
    plus16: <Plus size={16} width={2} />,
    up16: <Upload />,
    crop16: <Crop />,
    undo15: <Undo size={15} />,
    undo16: <Undo />,
    minus15: <Minus size={15} />,
    broken15: <Broken size={15} />,
    broken16: <Broken />,
    clock14: <Clock size={14} join />,
    clock15: <Clock size={15} join />,
    globe14: <Website />,
    ext14: <ExternalArrow />,
    cal15: <Calendar />,
    search: <Search />,
    pin16: <Pin />,
    sun15: <Sun size={15} />,
    sun16: <Sun />,
    img15: <PhotoKit />,
    link15: <Chain />,
    dot: <Dot />,
    ltick: <Tick />,
};

/* ------------------------------------------------------------------ a row that unfolds into a card */
export function Row({
    k,
    icon,
    title,
    sub,
    meta,
    flag,
    edited,
    grip,
    cls = '',
    onOpen,
    onGrip,
    onGripKey,
}: {
    k: string;
    icon: ReactNode;
    title: string;
    sub: ReactNode;
    meta?: ReactNode;
    flag?: ReactNode;
    edited: boolean;
    grip?: string;
    cls?: string;
    onOpen: () => void;
    onGrip?: (e: React.PointerEvent) => void;
    onGripKey?: (e: ReactKeyboardEvent) => void;
}) {
    return (
        <div className="sp-rw" data-k={k} data-drag={grip ? '' : undefined}>
            {grip ? (
                <button className="sp-grip" type="button" aria-label={`Move ${grip}. Use the up and down arrows`} data-grip onPointerDown={onGrip} onKeyDown={onGripKey}>
                    {I.grip15}
                </button>
            ) : (
                <span className="sp-grip" />
            )}
            <button className={`sp-row${cls ? ' ' + cls : ''}`} type="button" data-part={k} aria-expanded="false" onClick={onOpen}>
                <span className="ic">{icon}</span>
                <span className="tx">
                    <b>{title || <i className="sp-untitled">Untitled</i>}</b>
                    <span>{sub}</span>
                </span>
                {flag !== undefined && <span className="sp-flag">{flag}</span>}
                <span className="mk" data-on={edited}>
                    {edited && <span title="Edited, not out yet">{I.pen14}</span>}
                </span>
                <span className="mt">{meta}</span>
                {I.chev18}
            </button>
        </div>
    );
}

export type SaveMark = 'idle' | 'saved' | 'device' | 'bad';

/** A row's open card: its name, Saved, Close; the fields; then its actions. */
export function Card({ k, head, saved, onClose, children, foot, cls = '' }: { k: string; head: ReactNode; saved: SaveMark; onClose: () => void; children: ReactNode; foot?: ReactNode; cls?: string }) {
    return (
        <div className={`nl-o sp-o${cls ? ' ' + cls : ''}`} role="group" aria-label={typeof head === 'string' ? head : undefined} data-k={k} id="spO">
            <div className="nl-oh">
                {head && <span className="sp-oh">{head}</span>}
                <SavedMark state={saved} cls="sp-svd" />
                <button className="ad-ic nt-x" type="button" aria-label="Close" onClick={onClose}>
                    {I.x18}
                </button>
            </div>
            {children}
            {foot && <div className="nl-ob">{foot}</div>}
        </div>
    );
}

export function SavedMark({ state, cls = '' }: { state: SaveMark; cls?: string }) {
    if (state === 'idle') {
        return <span className={`nt-sv ${cls}`} hidden />;
    }

    return (
        <span className={`nt-sv ${cls}${state === 'bad' ? ' bad' : ''}`} key={state}>
            {state === 'device' ? I.pen15 : state === 'bad' ? I.x15 : I.tick15}
            <span>{state === 'device' ? 'On this device' : state === 'bad' ? 'Not saved' : 'Saved'}</span>
        </span>
    );
}

/* ------------------------------------------------------------------ typing areas: Archivo, placeholder on the caret's line */
const KEEP = ['P', 'A', 'BR', 'B', 'I', 'EM', 'STRONG'];
/** Her formatted text down to paragraphs, emphasis and links (the server cleans it again). */
export function cleanHtml(h: string): string {
    const d = document.createElement('div');
    d.innerHTML = h;
    [...d.querySelectorAll('*')].forEach((e) => {
        if (!KEEP.includes(e.tagName)) {
            e.replaceWith(...e.childNodes);
        } else {
            [...e.attributes].forEach((a) => {
                if (!(e.tagName === 'A' && a.name === 'href')) {
                    e.removeAttribute(a.name);
                }
            });
            if (e.tagName === 'A') {
                e.className = 'link';
            }
        }
    });
    let out = d.innerHTML.replace(/<div>/g, '<p>').replace(/<\/div>/g, '</p>');
    if (!/^<p>/.test(out.trim())) {
        out = '<p>' + out.replace(/<br>\s*<br>/g, '</p><p>') + '</p>';
    }

    return out.replace(/<p>\s*(<br>)?\s*<\/p>/g, '');
}

export function Area({
    id,
    value,
    placeholder,
    label,
    cls = '',
    rich = false,
    onText,
    onKeyDown,
    onFocus,
    onBlur,
    boxRef,
}: {
    id?: string;
    value: string;
    placeholder: string;
    label?: string;
    cls?: string;
    rich?: boolean;
    onText: (v: string) => void;
    onKeyDown?: (e: ReactKeyboardEvent<HTMLDivElement>) => void;
    onFocus?: () => void;
    onBlur?: (e: React.FocusEvent<HTMLDivElement>) => void;
    boxRef?: RefObject<HTMLDivElement>;
}) {
    const own = useRef<HTMLDivElement>(null);
    const box = boxRef ?? own;
    const ph = useRef<HTMLSpanElement>(null);
    const showPh = () => ph.current?.classList.toggle('on', !box.current?.textContent?.trim());

    useEffect(() => {
        if (box.current) {
            if (rich) {
                box.current.innerHTML = value;
            } else {
                box.current.innerText = value;
            }
            showPh();
        }
        /* only the first value: after that the box is hers */
    }, []);

    return (
        <div className={`sp-tw ${cls}`}>
            <div
                className="sp-ta"
                id={id}
                ref={box as RefObject<HTMLDivElement>}
                contentEditable
                suppressContentEditableWarning
                role="textbox"
                aria-multiline="true"
                spellCheck
                aria-label={label}
                onInput={(e) => {
                    showPh();
                    const el = e.currentTarget;
                    onText(rich ? cleanHtml(el.innerHTML) : el.innerText.replace(/\n+/g, ' ').trim());
                }}
                onPaste={(e) => {
                    e.preventDefault();
                    document.execCommand('insertText', false, e.clipboardData.getData('text/plain'));
                }}
                onKeyDown={(e) => {
                    if (!rich && e.key === 'Enter') {
                        e.preventDefault();
                    }
                    if (!rich && (e.ctrlKey || e.metaKey) && /^[bi]$/i.test(e.key)) {
                        e.preventDefault();
                    }
                    onKeyDown?.(e);
                }}
                onFocus={onFocus}
                onBlur={onBlur}
            />
            <span className="sp-ph" aria-hidden="true" ref={ph}>
                {placeholder}
            </span>
        </div>
    );
}

/** A labelled one-line field. */
export function Field({
    id,
    label,
    value,
    placeholder,
    onChange,
    type = 'text',
    bad,
    inputMode,
    after: tail,
    big,
}: {
    id: string;
    label: string;
    value: string;
    placeholder?: string;
    onChange: (v: string) => void;
    type?: string;
    bad?: boolean;
    inputMode?: 'url' | 'email' | 'decimal';
    after?: ReactNode;
    big?: boolean;
}) {
    return (
        <div className="k-f sp-f">
            <label className="k-fl" htmlFor={id}>
                {label}
            </label>
            <span className={`k-in sp-in${big ? ' big' : ''}${bad ? ' bad' : ''}`}>
                <input id={id} value={value} placeholder={placeholder} autoComplete="off" spellCheck={type === 'text'} type={type} inputMode={inputMode} onChange={(e) => onChange(e.target.value)} />
            </span>
            {tail}
        </div>
    );
}

/* ------------------------------------------------------------------ drag to reorder: the item lifts, the others slide apart, a dashed slot shows where it lands */
export function dragSort(e: React.PointerEvent, r: HTMLElement, peers: () => HTMLElement[], onDrop: (from: number, to: number) => void) {
    const pl = r.parentElement!;
    if (getComputedStyle(pl).position === 'static') {
        pl.style.position = 'relative';
    }
    const from = peers().indexOf(r);
    const top0 = r.offsetTop;
    const h = r.offsetHeight;
    const y0 = e.clientY;
    const slot = document.createElement('div');
    slot.className = 'sp-slot';
    slot.style.height = h + 'px';
    r.before(slot);
    r.classList.add('drag');
    const sr = slot.getBoundingClientRect();
    const pr = pl.getBoundingClientRect();
    Object.assign(r.style, {
        position: 'absolute',
        top: top0 + 'px',
        left: sr.left - pr.left + 'px',
        width: sr.width + 'px',
        margin: '0',
        boxSizing: 'border-box',
        zIndex: '3',
    });
    const flipMove = (fn: () => void) => {
        const os = peers().filter((x) => x !== r);
        const t0 = new Map(os.map((x) => [x, x.offsetTop]));
        fn();
        if (RM()) {
            return;
        }
        os.forEach((x) => {
            const d = t0.get(x)! - x.offsetTop;
            if (d) {
                x.animate([{ transform: `translateY(${d}px)` }, { transform: 'none' }], { duration: 220, easing: EASE });
            }
        });
    };
    const g = (e.target as Element).closest('[data-grip],[data-pgrip]') as HTMLElement;
    try {
        g.setPointerCapture(e.pointerId);
    } catch {
        /* the pointer may already be gone */
    }
    const mv = (ev: PointerEvent) => {
        const dy = ev.clientY - y0;
        r.style.top = top0 + dy + 'px';
        const mid = top0 + dy + h / 2;
        const os = peers().filter((x) => x !== r);
        const tgt = os.find((x) => mid < x.offsetTop + x.offsetHeight / 2);
        if (tgt) {
            if (slot.nextElementSibling !== tgt) {
                flipMove(() => tgt.before(slot));
            }
        } else {
            const last = os[os.length - 1];
            if (last && last.nextElementSibling !== slot) {
                flipMove(() => last.after(slot));
            }
        }
    };
    const up = () => {
        g.removeEventListener('pointermove', mv);
        g.removeEventListener('pointerup', up);
        g.removeEventListener('pointercancel', up);
        const to = [...pl.children].filter((x) => x === slot || (x !== r && peers().includes(x as HTMLElement))).indexOf(slot);
        const fin = () => {
            /* put the row back where React left it; the new order comes from the state */
            slot.replaceWith(r);
            const list = peers();
            if (list[from] !== r) {
                const ref = list.filter((x) => x !== r)[from];
                if (ref) {
                    ref.before(r);
                } else {
                    pl.append(r);
                }
            }
            r.classList.remove('drag');
            Object.assign(r.style, {
                position: '',
                top: '',
                left: '',
                width: '',
                margin: '',
                transform: '',
                boxSizing: '',
                zIndex: '',
            });
            /* the new order lands in the same frame, so nothing jumps */
            flushSync(() => onDrop(from, to));
        };
        if (RM()) {
            fin();

            return;
        }
        after(
            r.animate([{ top: r.style.top }, { top: slot.offsetTop + 'px' }], {
                duration: 200,
                easing: EASE,
                fill: 'forwards',
            }),
            200,
            fin,
        );
    };
    g.addEventListener('pointermove', mv);
    g.addEventListener('pointerup', up);
    g.addEventListener('pointercancel', up);
}

/** Note where each child sits, then after the change slide them from there (FLIP). `map` says which old key each new key was. */
export function flipFrom(box: HTMLElement | null, attr: string): (map?: (k: string) => string) => void {
    const tops = new Map<string, number>();
    [...(box?.children ?? [])].forEach((e) => {
        const k = (e as HTMLElement).dataset[attr];
        if (k != null) {
            tops.set(k, e.getBoundingClientRect().top);
        }
    });

    return (map) => {
        if (RM() || !box) {
            return;
        }
        [...box.children].forEach((e) => {
            const k = (e as HTMLElement).dataset[attr];
            if (k == null) {
                return;
            }
            const t = tops.get(map ? map(k) : k);
            if (t == null) {
                return;
            }
            const dy = t - e.getBoundingClientRect().top;
            if (dy) {
                e.animate([{ transform: `translateY(${dy}px)` }, { transform: 'none' }], { duration: 320, easing: EASE });
            }
        });
    };
}

/** Reorder a list (a copy). */
export function moved<T>(list: T[], from: number, to: number): T[] {
    const l = list.slice();
    const [x] = l.splice(from, 1);
    l.splice(Math.max(0, Math.min(l.length, to)), 0, x);

    return l;
}
