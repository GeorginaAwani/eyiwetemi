import { ReactNode, useEffect, useLayoutEffect, useRef, useState } from 'react';
import { prefersReducedMotion } from '../../../lib/motion';
import { ACCENTS, plainName, tone } from '../../../lib/tone';
import { KSelect, Unfold } from '../Controls';
import { Plus } from '../Icons';
import { Plan } from './types';

/* ---------------------------------------------------------------- a name field: tone numbers become marks, and the mark row helps */
export function NameInput({ id, value, onChange, placeholder, onEnter, field = 'name' }: { id: string; value: string; onChange: (v: string) => void; placeholder?: string; onEnter?: () => void; field?: string }) {
    const input = useRef<HTMLInputElement>(null);

    return (
        <span className="k-in">
            <input
                ref={input}
                id={id}
                data-f={field}
                value={value}
                placeholder={placeholder}
                autoComplete="off"
                spellCheck={false}
                onChange={(e) => {
                    const v = e.target.value;
                    if (/[A-Za-zÜüVv][1-5]/.test(v)) {
                        const pos = e.target.selectionStart ?? v.length;
                        const next = tone(v);
                        onChange(next);
                        const d = v.length - next.length;
                        window.requestAnimationFrame(() => input.current?.setSelectionRange(pos - d, pos - d));
                    } else {
                        onChange(v);
                    }
                }}
                onKeyDown={(e) => {
                    if (e.key === 'Enter' && onEnter) {
                        e.preventDefault();
                        onEnter();
                    }
                }}
            />
        </span>
    );
}

function Accents({ target }: { target: string }) {
    return (
        <div className="pl-acc" role="toolbar" aria-label="Tone marks">
            {ACCENTS.map((a) => (
                <button
                    key={a}
                    type="button"
                    tabIndex={-1}
                    onMouseDown={(e) => e.preventDefault()}
                    onClick={() => {
                        const i = document.getElementById(target) as HTMLInputElement | null;
                        if (i) {
                            i.focus();
                            document.execCommand('insertText', false, a);
                        }
                    }}
                >
                    {a}
                </button>
            ))}
        </div>
    );
}

/** Delete, asking first. */
export function DeleteRow({ label, question, onDelete }: { label: string; question: string; onDelete: () => void }) {
    const [ask, setAsk] = useState(false);

    return (
        <div className="pl-del">
            <button className="w-act" type="button" onClick={() => setAsk(true)}>
                {label}
            </button>
            <Unfold show={ask}>
                <div className="pl-delc">
                    <p>{question}</p>
                    <div className="pl-nb">
                        <button className="k-btn sm danger" type="button" onClick={onDelete}>
                            <span>Delete</span>
                        </button>
                        <button className="w-act" type="button" onClick={() => setAsk(false)}>
                            Cancel
                        </button>
                    </div>
                </div>
            </Unfold>
        </div>
    );
}

export function Head({ meta, children }: { meta: string; children?: ReactNode }) {
    return (
        <div className="pl-hd">
            <span className="k-meta">{meta}</span>
            <div className="acts">{children}</div>
        </div>
    );
}

export function Act({ label, onClick, disabledReason }: { label: string; onClick: () => void; disabledReason?: string }) {
    return (
        <button className="k-l pl-a" type="button" onClick={onClick} disabled={!!disabledReason} title={disabledReason}>
            <Plus />
            <span>{label}</span>
        </button>
    );
}

/** "Name" + the plain form Sweep will look for, and the tone-mark row. */
export function NewName({ show, placeholder, groups, onCreate, onCancel }: { show: boolean; placeholder: string; groups?: Plan['groups']; onCreate: (name: string, group?: number) => void; onCancel: () => void }) {
    const [name, setName] = useState('');
    const [group, setGroup] = useState(groups?.[0]?.id ?? 0);
    useEffect(() => {
        if (show) {
            setName('');
            window.setTimeout(() => document.getElementById('plNI')?.focus(), prefersReducedMotion() ? 0 : 200);
        }
    }, [show]);
    const done = () => name.trim() && onCreate(name.trim(), group);
    const plain = plainName(name.trim());

    return (
        <Unfold show={show} className="pl-newu" id="plNew">
            <div className="pl-new">
                <div className="k-f">
                    <label className="k-fl" htmlFor="plNI">
                        Name
                    </label>
                    <NameInput id="plNI" value={name} onChange={setName} placeholder={placeholder} onEnter={done} />
                </div>
                <div className="pl-sw" id="plNS" aria-live="polite">
                    {plain && plain !== name.trim() ? (
                        <span>
                            Typed as <b>{plain}</b>
                        </span>
                    ) : null}
                </div>
                {groups && (
                    <div className="k-f">
                        <span className="k-fl" id="plNGL">
                            Group
                        </span>
                        <KSelect id="plNG" labelledBy="plNGL" value={String(group)} options={groups.map((g) => ({ value: String(g.id), label: g.name }))} onPick={(v) => setGroup(Number(v))} />
                    </div>
                )}
                <Accents target="plNI" />
                <div className="pl-nb">
                    <button className="k-btn sm" type="button" onClick={done}>
                        <span>Create</span>
                    </button>
                    <button className="w-act" type="button" onClick={onCancel}>
                        Cancel
                    </button>
                </div>
            </div>
        </Unfold>
    );
}

export function RelLabel({ initial, onSave }: { initial: string; onSave: (v: string) => void }) {
    const el = useRef<HTMLSpanElement>(null);
    const timer = useRef(0);
    useLayoutEffect(() => {
        if (el.current) {
            el.current.textContent = initial;
        }
    }, []);

    return (
        <span
            ref={el}
            className="lb"
            contentEditable="plaintext-only"
            suppressContentEditableWarning
            data-ph="How"
            spellCheck
            onKeyDown={(e) => e.key === 'Enter' && (e.preventDefault(), el.current?.blur())}
            onInput={() => {
                window.clearTimeout(timer.current);
                timer.current = window.setTimeout(() => onSave(el.current?.textContent?.trim() ?? ''), 500);
            }}
        />
    );
}
