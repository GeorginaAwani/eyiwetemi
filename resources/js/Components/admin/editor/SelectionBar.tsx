import { EditorView } from 'prosemirror-view';
import { useEffect, useLayoutEffect, useRef, useState } from 'react';
import { addFootnote, closeFootnote, inQuote, Kind, setLink, toggleBold, toggleItalic, toggleQuote } from './plugins';
import { schema } from './schema';
import { Footnote, Quote, Close, LinkIcon } from '../Icons';
import { PHONE } from './shared';

/** The bar over selected words (computer): Bold, Italic, Link, Quote, Footnote. Link turns it into a link field. */
export function SelectionBar({ view, kind, linking, setLinking, run }: { view: EditorView | null; kind: Kind; linking: boolean; setLinking: (on: boolean) => void; run: (c: never) => void }) {
    const bar = useRef<HTMLDivElement>(null);
    const [pos, setPos] = useState<{ left: number; top: number } | null>(null);
    const sel = view?.state.selection;
    const show = !!view && (linking || (view.hasFocus() && !!sel && !sel.empty && sel.$from.parent.inlineContent)) && !PHONE();

    useLayoutEffect(() => {
        if (!show || !view || !bar.current) {
            if (!show) {
                setPos(null);
            }

            return;
        }
        const place = () => {
            const s = view.state.selection;
            const a = view.coordsAtPos(s.from);
            const b = view.coordsAtPos(s.to);
            const w = bar.current!.offsetWidth;
            const h = bar.current!.offsetHeight;
            const mid = a.top === b.top ? (a.left + b.right) / 2 : (a.left + b.left) / 2;
            const left = Math.max(12, Math.min(window.innerWidth - w - 12, mid - w / 2));
            const y = Math.min(a.top, b.top) - h - 12;
            setPos({ left, top: y < 70 ? Math.max(a.bottom, b.bottom) + 12 : y });
        };
        place();
        window.addEventListener('scroll', place, { passive: true });

        return () => window.removeEventListener('scroll', place);
    }, [show, view, sel, linking]);

    const marks = view && sel ? sel.$from.marks().concat(view.state.storedMarks ?? []) : [];
    const has = (name: string) => !!view && !!sel && (view.state.doc.rangeHasMark(sel.from, sel.to, schema.marks[name]) || marks.some((m) => m.type.name === name));

    return (
        <div
            ref={bar}
            className={`w-tb${show && pos ? ' on' : ''}${linking ? ' lk' : ''}`}
            id="selbar"
            role="toolbar"
            aria-label="Format"
            style={pos ? { left: pos.left, top: pos.top } : undefined}
            onMouseDown={(e) => !(e.target as HTMLElement).closest('input') && e.preventDefault()}
        >
            {linking ? (
                <LinkField
                    onDone={(href) => {
                        setLinking(false);
                        if (href !== null) {
                            run(setLink(href) as never);
                        } else {
                            view?.focus();
                        }
                    }}
                />
            ) : (
                <>
                    <button type="button" aria-label="Bold" title="Bold" className={has('bold') ? 'act' : undefined} onClick={() => run(toggleBold as never)}>
                        <b className="w-g">B</b>
                    </button>
                    <button type="button" aria-label="Italic" title="Italic" className={has('italic') ? 'act' : undefined} onClick={() => run(toggleItalic as never)}>
                        <i className="w-g it">I</i>
                    </button>
                    <button type="button" aria-label="Link" title="Link · Ctrl K" onClick={() => setLinking(true)}>
                        <LinkIcon />
                    </button>
                    <button type="button" aria-label="Quote" title="Quote" className={view && inQuote(view.state) ? 'act' : undefined} onClick={() => run(toggleQuote(kind) as never)}>
                        <Quote />
                    </button>
                    <button
                        type="button"
                        aria-label="Footnote"
                        title="Footnote · Ctrl Alt F"
                        onClick={() => {
                            closeFootnote();
                            run(addFootnote as never);
                        }}
                    >
                        <Footnote />
                    </button>
                </>
            )}
        </div>
    );
}

function LinkField({ onDone }: { onDone: (href: string | null) => void }) {
    const input = useRef<HTMLInputElement>(null);
    useEffect(() => input.current?.focus(), []);

    return (
        <>
            <input
                ref={input}
                type="url"
                placeholder="Paste a link, then Enter"
                aria-label="Link"
                onKeyDown={(e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        onDone(e.currentTarget.value.trim());
                    }
                    if (e.key === 'Escape') {
                        e.preventDefault();
                        e.stopPropagation();
                        onDone(null);
                    }
                }}
            />
            <button type="button" aria-label="Cancel" onClick={() => onDone(null)}>
                <Close size={14} width={2} />
            </button>
        </>
    );
}
