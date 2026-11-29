import "../../../../css/admin/people.css";
import { ReactNode } from 'react';

/** The search term marked where it appears. */
export function hl(text: string, q: string): ReactNode {
    if (!q) {
        return text;
    }
    const i = text.toLowerCase().indexOf(q);

    return i < 0 ? (
        text
    ) : (
        <>
            {text.slice(0, i)}
            <mark className="cm-mk">{text.slice(i, i + q.length)}</mark>
            {text.slice(i + q.length)}
        </>
    );
}
