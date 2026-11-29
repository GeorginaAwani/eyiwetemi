import "../../../../css/admin/plan.css";
import { useLayoutEffect, useRef, useState } from 'react';
import { DeleteRow } from './shared';
import { Plan, Api } from './types';

/* ---------------------------------------------------------------- plot: points on threads, placed in chapters */
export function PointText({ initial, onSave, autoFocus }: { initial: string; onSave: (v: string) => void; autoFocus: boolean }) {
    const el = useRef<HTMLParagraphElement>(null);
    const timer = useRef(0);
    useLayoutEffect(() => {
        if (el.current) {
            el.current.textContent = initial;
            if (autoFocus) {
                el.current.focus();
            }
        }
    }, []);

    return (
        <p
            ref={el}
            className="x"
            contentEditable="plaintext-only"
            suppressContentEditableWarning
            data-ph="What happens"
            spellCheck
            onKeyDown={(e) => e.key === 'Enter' && (e.preventDefault(), el.current?.blur())}
            onInput={() => {
                window.clearTimeout(timer.current);
                timer.current = window.setTimeout(() => onSave(el.current?.textContent?.trim() ?? ''), 500);
            }}
        />
    );
}

/** The thread being followed: rename, colour, delete (its points move to another thread). */
export function ThreadTools({ thread, api, onGone }: { thread: Plan['threads'][number]; api: Api; onGone: () => void }) {
    const [name, setName] = useState(thread.name);
    const timer = useRef(0);

    return (
        <div className="pl-new sm">
            <div className="k-f">
                <label className="k-fl" htmlFor="plTN">
                    Thread name
                </label>
                <span className="k-in">
                    <input
                        id="plTN"
                        value={name}
                        autoComplete="off"
                        onChange={(e) => {
                            setName(e.target.value);
                            window.clearTimeout(timer.current);
                            const v = e.target.value.trim();
                            timer.current = window.setTimeout(() => v && api('PATCH', `threads/${thread.id}`, { name: v }), 500);
                        }}
                    />
                </span>
            </div>
            <DeleteRow label="Delete this thread" question={`Delete ${thread.name}? Its points move to another thread.`} onDelete={async () => (await api('DELETE', `threads/${thread.id}`)) && onGone()} />
        </div>
    );
}
