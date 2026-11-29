import "../../../../css/admin/newsletter.css";
import { useEffect, useRef, useState } from 'react';
import { prefersReducedMotion } from '../../../lib/motion';
import { tone } from '../../../lib/tone';

/** Add a name for the POV: it joins the Plan's characters. */
export function NewPov({ show, onCreate, onCancel }: { show: boolean; onCreate: (name: string) => void; onCancel: () => void }) {
    const [name, setName] = useState('');
    const input = useRef<HTMLInputElement>(null);
    useEffect(() => {
        if (show) {
            setName('');
            window.setTimeout(() => input.current?.focus(), prefersReducedMotion() ? 0 : 120);
        }
    }, [show]);

    return (
        <div className="wc-sndw wc-povw">
            <div className={`w-sndp w-povp${show ? ' open' : ''}`} role="dialog" aria-label="Add a name">
                <div className="k-f">
                    <label className="k-fl" htmlFor="povN">
                        Name
                    </label>
                    <span className="k-in">
                        <input
                            ref={input}
                            id="povN"
                            placeholder="e.g. Xu2 Wei1"
                            autoComplete="off"
                            spellCheck={false}
                            value={name}
                            onChange={(e) => setName(/[A-Za-zÜüVv][1-5]/.test(e.target.value) ? tone(e.target.value) : e.target.value)}
                            onKeyDown={(e) => {
                                if (e.key === 'Enter' && name.trim()) {
                                    e.preventDefault();
                                    onCreate(name.trim());
                                }
                                if (e.key === 'Escape') {
                                    onCancel();
                                }
                            }}
                        />
                    </span>
                </div>
                <div className="acts">
                    <button className="w-act" type="button" onClick={onCancel}>
                        Cancel
                    </button>
                    <button className="k-btn line sm" type="button" disabled={!name.trim()} onClick={() => onCreate(name.trim())}>
                        <span>Add</span>
                    </button>
                </div>
            </div>
        </div>
    );
}
