import { useEffect, useRef, useState } from 'react';
import SendButton, { SendState } from '@/Components/site/SendButton';
import { inertWhen } from '@/lib/dom';
import { fieldErrors, json } from '@/lib/http';
import { forgetReading } from '@/Components/site/Offline';
import { prefersReducedMotion } from '@/lib/motion';
import { plural } from '@/lib/text';
import { useDismiss } from '@/lib/useDismiss';
import { bad } from '@/Components/site/settings/help';

/** Delete: the same card as Sign in. Type your username to confirm. */
export function DeleteCard({ open, onClose, username, comments }: { open: boolean; onClose: () => void; username: string; comments: number }) {
    const [typed, setTyped] = useState('');
    const [state, setState] = useState<SendState>('idle');
    const [help, setHelp] = useState<string | null>(null);
    const card = useRef<HTMLDivElement>(null);
    const last = useRef<HTMLElement | null>(null);

    useDismiss([], () => onClose(), { outside: false, when: open });

    useEffect(() => {
        if (!open) {
            return;
        }
        last.current = document.activeElement as HTMLElement;
        setTyped('');
        setHelp(null);
        const t = window.setTimeout(() => card.current?.querySelector('input')?.focus({ preventScroll: true }), prefersReducedMotion() ? 0 : 220);

        return () => {
            window.clearTimeout(t);
            last.current?.focus({ preventScroll: true });
        };
    }, [open, onClose]);

    const match = typed.trim().toLowerCase() === username;
    const go = async () => {
        if (!match || state !== 'idle') {
            return;
        }
        setState('sending');
        const { status, data } = await json<{ redirect: string }>('DELETE', '/settings/account', { username: typed });
        if (status === 200) {
            setState('sent');
            /* the chapters kept for offline reading go with the account */
            forgetReading();
            window.setTimeout(() => window.location.assign(data.redirect ?? '/'), 300);

            return;
        }
        setState('idle');
        setHelp(fieldErrors(data).username ?? 'Something went wrong. Try again.');
    };

    return (
        <div className={`au-layer${open ? ' open' : ''}`} aria-hidden={!open} onMouseDown={(e) => e.target === e.currentTarget && onClose()} {...inertWhen(!open)}>
            <div ref={card} className={`au-card a del${open ? ' settle-in' : ''}`} role="dialog" aria-modal="true" aria-labelledby="delT">
                <button className="au-x" type="button" aria-label="Close" onClick={onClose}>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" aria-hidden="true">
                        <path d="M6 6l12 12M18 6 6 18" />
                    </svg>
                </button>
                <div className="au-st">
                    <h2 id="delT">Delete your account?</h2>
                    <p>Your likes, follows and {plural(comments, 'comment')} are deleted. Replies from others stay, under “Comment deleted”.</p>
                    <div className="au-f">
                        <label className="au-l" htmlFor="delIn">
                            Type <b style={{ color: 'var(--ink)' }}>{username}</b> to confirm
                        </label>
                        <div className={`au-in${help ? ' bad' : ''}`}>
                            <input id="delIn" type="text" autoComplete="off" autoCapitalize="none" spellCheck={false} value={typed} onChange={(e) => setTyped(e.target.value)} />
                        </div>
                        {help && <div className="au-help bad">{bad(help)?.node}</div>}
                    </div>
                    <div className="au-mb">
                        <button type="button" className="btn line" onClick={onClose}>
                            Cancel
                        </button>
                        <SendButton type="button" className="pf-danger solid" state={state} disabled={!match} onClick={go}>
                            Delete account
                        </SendButton>
                    </div>
                </div>
            </div>
        </div>
    );
}
