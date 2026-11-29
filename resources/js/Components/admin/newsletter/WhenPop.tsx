import "../../../../css/admin/plan.css";
import "../../../../css/admin/people.css";
import "../../../../css/admin/notes.css";
import "../../../../css/admin/newsletter.css";
import { CSSProperties, useEffect, useState } from 'react';
import { KSelect, wait } from '../Controls';
import { Ring } from '../Icons';
import { tFmt, TIMES } from '../notes/lines';
import { prefersReducedMotion as RM } from '../../../lib/motion';
import { I } from './icons';

/* ------------------------------------------------------------------ a day and a time, WAT */
export function WhenPop({
    cls,
    style,
    box,
    title,
    days,
    day: day0,
    time: time0,
    past,
    back,
    onBack,
    onClose,
    onSave,
}: {
    cls: string;
    style: CSSProperties;
    box: React.RefObject<HTMLDivElement>;
    title: string;
    days: { value: string; label: string }[];
    day: string;
    time: string;
    past: (d: string, t: string) => boolean;
    back?: string;
    onBack?: () => void;
    onClose: () => void;
    onSave: (d: string, t: string) => Promise<string>;
}) {
    const [day, setDay] = useState(day0);
    const [time, setTime] = useState(time0);
    const [err, setErr] = useState('');
    const uid = title.replace(/\W/g, '');

    useEffect(() => {
        window.setTimeout(() => (box.current?.querySelector('.k-sbtn') as HTMLElement | null)?.focus(), RM() ? 0 : 80);
    }, []);

    return (
        <div className={cls} role="dialog" aria-label={title} ref={box} style={style}>
            <button className="ad-ic x" type="button" aria-label="Close" onClick={onClose}>
                {I.x16}
            </button>
            <h3>{title}</h3>
            <div className="nt-when">
                <div className="nt-f">
                    <span className="k-fl" id={`${uid}D`}>
                        Day
                    </span>
                    <KSelect className="cm-wsw nt-ps" buttonClassName="k-sbtn cm-ws" labelledBy={`${uid}D`} value={day} options={days} onPick={(v) => (setDay(v), setErr(''))} />
                </div>
                <div className="nt-f">
                    <span className="k-fl" id={`${uid}T`}>
                        Time, WAT
                    </span>
                    <KSelect className="cm-wsw nt-ps" buttonClassName="k-sbtn cm-ws" labelledBy={`${uid}T`} value={time} options={TIMES.map((t) => ({ value: t, label: tFmt(t) }))} onPick={(v) => (setTime(v), setErr(''))} />
                </div>
            </div>
            {err && <p className="pp">{err}</p>}
            <div className="pf">
                {back && (
                    <button className="w-act" type="button" onClick={onBack}>
                        {I.undo16}
                        <span>{back}</span>
                    </button>
                )}
                <button
                    className="k-btn sm"
                    type="button"
                    disabled={past(day, time)}
                    onClick={async (e) => {
                        const b = e.currentTarget;
                        b.classList.add('busy');
                        const [msg] = await Promise.all([onSave(day, time), wait(RM() ? 300 : 800)]);
                        b.classList.remove('busy');
                        setErr(msg);
                    }}
                >
                    <span>Save</span>
                    <Ring />
                </button>
            </div>
        </div>
    );
}
