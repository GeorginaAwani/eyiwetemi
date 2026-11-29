import "../../../../css/admin/people.css";
import { FormEvent, useEffect, useRef, useState } from 'react';
import { Unfold } from '../Controls';
import { Av, PI } from '../People';
import { prefersReducedMotion } from '../../../lib/motion';
import { Props } from './types';

/** The reply field under a comment or note: it unfolds in place; Enter sends, Esc folds it away. */
export function ReplyForm({ show, me, onSend, onClose }: { show: boolean; me: Props['me']; onSend: (text: string) => Promise<boolean>; onClose: () => void }) {
    const [text, setText] = useState('');
    const [busy, setBusy] = useState(false);
    const input = useRef<HTMLInputElement>(null);

    useEffect(() => {
        if (show) {
            window.setTimeout(() => input.current?.focus(), prefersReducedMotion() ? 0 : 220);
        }
    }, [show]);

    async function submit(e: FormEvent) {
        e.preventDefault();
        if (!text.trim() || busy) {
            return;
        }
        setBusy(true);
        if (await onSend(text.trim())) {
            setText('');
        }
        setBusy(false);
    }

    return (
        <Unfold show={show} className="pp-rfu">
            <form
                className="cm-rf"
                onSubmit={submit}
                onKeyDown={(e) => {
                    if (e.key === 'Escape') {
                        e.stopPropagation();
                        onClose();
                    }
                }}
            >
                <span className="cm-me">
                    <Av seed="me" size={28} me photo={me.photo} />
                </span>
                <span className="k-in sm">
                    <input ref={input} placeholder="Reply" aria-label="Reply" autoComplete="off" value={text} onChange={(e) => setText(e.target.value)} />
                </span>
                <button className="ad-ic cm-snd" type="submit" aria-label="Send" disabled={!text.trim() || busy}>
                    {PI.send}
                </button>
            </form>
        </Unfold>
    );
}
