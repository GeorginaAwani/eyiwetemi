import { EditorView } from 'prosemirror-view';
import { watTime } from './chapters';
import { schema } from './schema';

export const PHONE = () => window.matchMedia('(max-width:600px)').matches;

const countWords = (t: string) => (t.match(/[\p{L}\p{N}’']+/gu) ?? []).length;

export const plain = (el: HTMLElement | null) => (el?.innerText ?? '').replace(/ /g, ' ').trim();

/** Words in the page, its footnotes included (they are printed too). */
export function wordsIn(view: EditorView | null): number {
    if (!view) {
        return 0;
    }
    const doc = view.state.doc;
    let n = countWords(doc.textBetween(0, doc.content.size, '\n', '\n'));
    doc.descendants((node) => {
        if (node.type === schema.nodes.footnote) {
            n += countWords(node.attrs.text);
        }
    });

    return n;
}

/** "Today, 9:40 pm", "Yesterday, 8:15 pm" or "9 Oct, 8:15 pm" (WAT). */
export function when(iso: string): string {
    const day = (d: Date) => d.toLocaleDateString('en-CA', { timeZone: 'Africa/Lagos' });
    const d = new Date(iso);
    const today = new Date();
    const yesterday = new Date(Date.now() - 86400000);
    const name = day(d) === day(today) ? 'Today' : day(d) === day(yesterday) ? 'Yesterday' : d.toLocaleDateString('en-GB', { timeZone: 'Africa/Lagos', day: 'numeric', month: 'short' });

    return `${name}, ${watTime(iso)}`;
}
