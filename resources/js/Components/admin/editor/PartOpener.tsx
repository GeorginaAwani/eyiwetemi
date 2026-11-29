import "../../../../css/admin/write.css";
import "../../../../css/admin/plan.css";
import { useLayoutEffect, useRef } from 'react';
import { Quote } from '../Icons';
import { EditableTitle } from './EditableTitle';
import { QuoteBlock } from './QuoteBlock';
import { plain } from './shared';
import { Work, Quote as QuoteType, Item } from './types';

/** A part's own page: its number in the novel's style, its title, a line about it, a heading quote. */
export function PartOpener({
    work,
    item,
    kick,
    quote,
    setQuote,
    queue,
    titleEl,
}: {
    work: Work;
    item: Item;
    kick: string;
    quote: QuoteType;
    setQuote: (q: QuoteType) => void;
    queue: (p: Record<string, unknown> | null, delay?: number) => void;
    titleEl: React.RefObject<HTMLHeadingElement>;
}) {
    const desc = useRef<HTMLParagraphElement>(null);
    useLayoutEffect(() => {
        if (desc.current) {
            desc.current.textContent = item.description;
        }
    }, []);
    void work;

    return (
        <div className="w-part">
            {kick && <span className="w-hn">{kick}</span>}
            <EditableTitle el={titleEl} initial={item.title} placeholder="Title" className="w-tt w-ce" onText={(t) => queue({ title: t })} onEnter={() => desc.current?.focus()} />
            <p
                ref={desc}
                className="w-pd w-ce"
                id="pd"
                contentEditable
                suppressContentEditableWarning
                data-ph="Description"
                onInput={(e) => {
                    if (!e.currentTarget.textContent?.trim()) {
                        e.currentTarget.innerHTML = '';
                    }
                    queue({ description: plain(e.currentTarget) });
                }}
                onPaste={(e) => {
                    e.preventDefault();
                    document.execCommand('insertText', false, e.clipboardData.getData('text/plain'));
                }}
            />
            {quote ? (
                <QuoteBlock quote={quote} onChange={(q) => queue({ quote: q })} onRemove={() => (setQuote(null), queue({ quote: null }, 0))} />
            ) : (
                <div className="q-row pt">
                    <button className="wc-qb" type="button" id="qB" onClick={() => setQuote({ q: '', by: '' })}>
                        <Quote size={15} />
                        <span>Quote</span>
                    </button>
                </div>
            )}
        </div>
    );
}
