import "../../../../css/admin/write.css";
import { EditorView } from 'prosemirror-view';
import { useRef, useState } from 'react';
import { bulletList, Kind, sceneBreak, toggleQuote, topBlock } from './plugins';
import { schema } from './schema';
import { List, Quote, Break, Plus, Picture } from '../Icons';
import { useDismiss } from '../../../lib/useDismiss';

/** The + on an empty line (computer): Quote, Scene break, and a list or picture in essays. */
export function PlusMenu({ view, kind, onImage, run }: { view: EditorView | null; kind: Kind; onImage: () => void; run: (c: never) => void }) {
    const [open, setOpen] = useState(false);
    let top: number | null = null;
    if (view && view.hasFocus() && view.state.selection.empty) {
        const b = topBlock(view.state);
        if (b && b.node.type === schema.nodes.paragraph && b.node.content.size === 0) {
            const dom = view.nodeDOM(b.pos) as HTMLElement | null;
            if (dom) {
                top = view.dom.offsetTop + dom.offsetTop + dom.offsetHeight / 2 - 18;
            }
        }
    }
    const shown = top !== null || open;
    const last = useRef(0);
    if (top !== null) {
        last.current = top;
    }
    useDismiss([], () => setOpen(false), { escape: false, ignore: '#plm,#plus', when: open });
    const items: [string, JSX.Element, string, () => void][] = [
        ['quote', <Quote />, 'Quote', () => run(toggleQuote(kind) as never)],
        ...(kind !== 'poem' ? [['brk', <Break />, 'Scene break', () => run(sceneBreak(true) as never)] as [string, JSX.Element, string, () => void]] : []),
        ...(kind === 'essay' ? [['ul', <List />, 'List', () => run(bulletList() as never)] as [string, JSX.Element, string, () => void]] : []),
        ...(kind === 'essay' || kind === 'story' ? [['img', <Picture />, 'Image', onImage] as [string, JSX.Element, string, () => void]] : []),
    ];

    return (
        <>
            <button
                className={`w-plus${shown ? ' on' : ''}`}
                id="plus"
                type="button"
                aria-label="Insert"
                aria-expanded={open}
                style={{ top: last.current }}
                onMouseDown={(e) => e.preventDefault()}
                onClick={() => setOpen(!open)}
            >
                <Plus />
            </button>
            <div className={`w-plm${open ? ' open' : ''}`} id="plm" role="menu" style={{ top: last.current + 44 }} onMouseDown={(e) => e.preventDefault()}>
                {items.map(([k, icon, text, act]) => (
                    <button
                        key={k}
                        type="button"
                        role="menuitem"
                        onClick={() => {
                            setOpen(false);
                            act();
                        }}
                    >
                        {icon}
                        <span>{text}</span>
                    </button>
                ))}
            </div>
        </>
    );
}
