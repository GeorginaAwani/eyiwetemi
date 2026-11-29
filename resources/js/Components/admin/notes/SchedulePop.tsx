import "../../../../css/admin/plan.css";
import "../../../../css/admin/people.css";
import "../../../../css/admin/notes.css";
import "../../../../css/admin/newsletter.css";
import { CSSProperties, useEffect, useState } from 'react';
import { KSelect, wait } from '../Controls';
import { Ring } from '../Icons';
import { tFmt, dDay, pd, TIMES, ymd } from './lines';
import { json } from '../../../lib/http';
import { prefersReducedMotion as RM } from '../../../lib/motion';
import { I } from './icons';
import { NoteRow } from './types';

/* ------------------------------------------------------------------ Schedule: a day and a time, WAT */
type SchedulePopProps = {
    cls: string;
    style: CSSProperties;
    box: React.RefObject<HTMLDivElement>;
    note: NoteRow;
    now: string;
    onClose: () => void;
    onDone: (n: NoteRow, folds: boolean) => void;
    flush: () => Promise<void>;
};

export function SchedulePop({
    cls,
    style,
    box,
    note,
    now,
    onClose,
    onDone,
    flush,
}: SchedulePopProps) {
    const today = now.slice(0, 10);
    const days = [...Array(30)].map((_, i) => {
        const x = pd(today);
        x.setDate(x.getDate() + i);

        return ymd(x);
    });
    const at = note.at ?? `${days[2]}T09:00`;
    const [day, setDay] = useState(at.slice(0, 10));
    const [time, setTime] = useState(at.slice(11, 16));
    const [err, setErr] = useState('');
    const past = `${day}T${time}` <= now;
    const sch = note.state === 'sch';

    useEffect(() => {
        window.setTimeout(() => (box.current?.querySelector('.k-sbtn') as HTMLElement | null)?.focus(), RM() ? 0 : 80);
    }, []);

    async function go(btn: HTMLElement) {
        await flush();
        btn.classList.add('busy');
        const [{ status: st, data }] = await Promise.all([json<{ note: NoteRow; errors?: Record<string, string[]> }>('POST', `/notes/${note.id}/schedule`, { day, time }), wait(RM() ? 300 : 900)]);
        btn.classList.remove('busy');
        if (st === 200 && data.note) {
            onDone(data.note, true);
        } else {
            setErr(data.errors?.day?.[0] ?? 'That didn’t work. Try again.');
        }
    }
    async function un() {
        const { data } = await json<{ note: NoteRow }>('DELETE', `/notes/${note.id}/schedule`);
        if (data.note) {
            onDone(data.note, false);
        }
    }

    return (
        <div className={cls} role="dialog" aria-label="Schedule" ref={box} style={style}>
            <button className="ad-ic x" type="button" aria-label="Close" onClick={onClose}>
                {I.x16}
            </button>
            <h3>Schedule</h3>
            <div className="nt-when">
                <div className="nt-f">
                    <span className="k-fl" id="ntDSL">
                        Day
                    </span>
                    <KSelect
                        className="cm-wsw nt-ps"
                        buttonClassName="k-sbtn cm-ws"
                        labelledBy="ntDSL"
                        value={day}
                        options={days.map((d) => ({ value: d, label: dDay(d) + (d === today ? ' · today' : '') }))}
                        onPick={(v) => {
                            setDay(v);
                            setErr('');
                        }}
                    />
                </div>
                <div className="nt-f">
                    <span className="k-fl" id="ntTSL">
                        Time, WAT
                    </span>
                    <KSelect
                        className="cm-wsw nt-ps"
                        buttonClassName="k-sbtn cm-ws"
                        labelledBy="ntTSL"
                        value={time}
                        options={TIMES.map((t) => ({ value: t, label: tFmt(t) }))}
                        onPick={(v) => {
                            setTime(v);
                            setErr('');
                        }}
                    />
                </div>
            </div>
            {err && <p className="pp">{err}</p>}
            <div className="pf">
                {sch && (
                    <button className="w-act" type="button" onClick={() => void un()}>
                        {I.x17}
                        <span>Unschedule</span>
                    </button>
                )}
                <button className="k-btn sm" type="button" disabled={past} onClick={(e) => void go(e.currentTarget)}>
                    {I.clock16}
                    <span>{sch ? 'Save' : 'Schedule'}</span>
                    <Ring />
                </button>
            </div>
        </div>
    );
}
