import "../../../../css/admin/write.css";
import "../../../../css/admin/plan.css";
import { useLayoutEffect, useRef } from 'react';
import { Close } from '../Icons';
import { prefersReducedMotion } from '../../../lib/motion';
import { plain } from './shared';

/** A heading quote: the words and who said it, written in place. */
export function QuoteBlock({ quote, onChange, onRemove, onDone }: { quote: { q: string; by: string }; onChange: (q: { q: string; by: string }) => void; onRemove: () => void; onDone?: () => void }) {
    const q = useRef<HTMLSpanElement>(null);
    const by = useRef<HTMLSpanElement>(null);
    const box = useRef<HTMLDivElement>(null);
    useLayoutEffect(() => {
        if (q.current && by.current) {
            q.current.textContent = quote.q;
            by.current.textContent = quote.by;
        }
        if (!quote.q) {
            q.current?.focus();
        }
        if (!prefersReducedMotion()) {
            box.current?.animate(
                [
                    { opacity: 0, transform: 'translateY(-6px)' },
                    { opacity: 1, transform: 'none' },
                ],
                { duration: 320, easing: 'cubic-bezier(.22,1,.36,1)' },
            );
        }
    }, []);
    const changed = () => onChange({ q: q.current?.innerText.trim() ?? '', by: plain(by.current) });

    return (
        <div className="epi ed" id="qE" ref={box}>
            <span ref={q} className="q w-ce" id="qQ" contentEditable="plaintext-only" suppressContentEditableWarning data-ph="Quote" spellCheck onInput={changed} />
            <span
                ref={by}
                className="by w-ce"
                id="qBy"
                contentEditable="plaintext-only"
                suppressContentEditableWarning
                data-ph="Who said it"
                spellCheck
                onInput={changed}
                onKeyDown={(e) => {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        onDone?.();
                    }
                }}
            />
            <button
                className="x ad-ic"
                type="button"
                id="qX"
                aria-label="Remove quote"
                onClick={() => {
                    if (prefersReducedMotion() || !box.current) {
                        onRemove();
                    } else {
                        box.current.animate([{ opacity: 1 }, { opacity: 0 }], { duration: 200 }).onfinish = onRemove;
                    }
                }}
            >
                <Close size={16} />
            </button>
        </div>
    );
}
