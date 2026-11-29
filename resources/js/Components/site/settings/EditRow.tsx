import { FormEvent, ReactNode, useEffect, useRef, useState } from 'react';
import SendButton, { SendState } from '@/Components/site/SendButton';
import { inertWhen } from '@/lib/dom';
import { prefersReducedMotion } from '@/lib/motion';
import { Help } from '@/Components/site/settings/help';
import { TICK, ARC, EYE, EYE_OFF } from '@/Components/site/settings/icons';

/** A field inside an edit row. */
export function EditField({
    name,
    label,
    type = 'text',
    value,
    onChange,
    help,
    at,
    status,
    placeholder = '',
}: {
    name: string;
    label?: string;
    type?: 'text' | 'email' | 'password';
    value: string;
    onChange: (v: string) => void;
    help: Help;
    at?: boolean;
    status?: 'idle' | 'check' | 'ok';
    placeholder?: string;
}) {
    const [show, setShow] = useState(false);

    return (
        <div className="pf-ef">
            {label && <span className="pf-el">{label}</span>}
            <label className={`pf-ein${help?.bad ? ' bad' : ''}`}>
                {at && <span className="pf-at">@</span>}
                <input
                    name={name}
                    type={type === 'password' && show ? 'text' : type}
                    value={value}
                    placeholder={placeholder}
                    aria-label={label}
                    autoCapitalize={at || type === 'email' ? 'none' : undefined}
                    spellCheck={at || type === 'email' ? false : undefined}
                    autoComplete={type === 'password' ? (name === 'cur' ? 'current-password' : 'new-password') : 'off'}
                    onChange={(e) => onChange(e.target.value)}
                />
                {at && <span className="pf-st2">{status === 'ok' ? TICK : status === 'check' ? ARC : null}</span>}
                {type === 'password' && (
                    <button type="button" className={`pf-eye${show ? ' on' : ''}`} aria-label={show ? 'Hide password' : 'Show password'} onClick={() => setShow((s) => !s)}>
                        <span className="e1">{EYE}</span>
                        <span className="e2">{EYE_OFF}</span>
                    </button>
                )}
            </label>
            <div className={`pf-eh${help?.bad ? ' bad' : ''}`}>{help?.node}</div>
        </div>
    );
}

/** A row that opens in place: the value folds away, the form unfolds. */
export function EditRow({
    k,
    label,
    open,
    onOpen,
    onClose,
    action,
    locked,
    view,
    form,
    onSubmit,
    sending,
    saveLabel = 'Save',
    extra,
    rowClass = '',
}: {
    k: string;
    label: string;
    open: boolean;
    onOpen: () => void;
    onClose: () => void;
    action: string;
    locked?: boolean;
    view: ReactNode;
    form: ReactNode;
    onSubmit: (e: FormEvent) => void;
    sending: SendState;
    saveLabel?: string;
    extra?: ReactNode;
    rowClass?: string;
}) {
    const row = useRef<HTMLDivElement>(null);
    useEffect(() => {
        if (!open) {
            return;
        }
        const t = window.setTimeout(() => row.current?.querySelector<HTMLInputElement>('.pf-edw input:not([hidden])')?.focus({ preventScroll: true }), prefersReducedMotion() ? 0 : 160);

        return () => window.clearTimeout(t);
    }, [open]);

    return (
        <div
            ref={row}
            className={`pf-srow pf-er${open ? ' editing' : ''}${locked ? ' locked' : ''} ${rowClass}`.trim()}
            data-k={k}
            onKeyDown={(e) => {
                if (e.key === 'Escape' && open) {
                    e.stopPropagation();
                    onClose();
                }
            }}
        >
            <span className="pf-sl">{label}</span>
            <div className="pf-sv2">
                <div className={`pf-cl pf-vw${open ? '' : ' on'}`} {...inertWhen(open)}>
                    <div>{view}</div>
                </div>
                <div className={`pf-cl pf-edw${open ? ' on' : ''}`} {...inertWhen(!open)}>
                    <div>
                        <form className="pf-ebody" noValidate onSubmit={onSubmit}>
                            {form}
                            <div className="pf-eacts">
                                <SendButton className="btn solid pf-esave" type="submit" state={sending}>
                                    {saveLabel}
                                </SendButton>
                                <button type="button" className="pf-ecancel" onClick={onClose}>
                                    Cancel
                                </button>
                                {extra}
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <button type="button" className="pf-sa" aria-disabled={locked || undefined} onClick={() => !locked && onOpen()}>
                {action}
            </button>
        </div>
    );
}

/** "Saved" with a tick, for a moment, beside the value. */
export function useSaved(): [boolean, () => void] {
    const [on, setOn] = useState(false);
    const t = useRef<number>();

    return [
        on,
        () => {
            setOn(true);
            window.clearTimeout(t.current);
            t.current = window.setTimeout(() => setOn(false), 2600);
        },
    ];
}

export const Saved = ({ on }: { on: boolean }) => (
    <span className={`pf-saved${on ? ' show' : ''}`} aria-live="polite">
        {TICK}
        {on ? 'Saved' : ''}
    </span>
);
