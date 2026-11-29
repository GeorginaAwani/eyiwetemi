import "../../../../css/admin/plan.css";
import { useState } from 'react';
import { blocksOf, diff } from './publish';
import { Laptop, Phone, Ring } from '../Icons';
import { deviceKind } from '../../../lib/offline';
import { when } from './shared';
import { Other } from './types';

/* ---------------------------------------------------------------- two drafts of one chapter */
const DEVICE_NAME: Record<string, string> = { phone: 'Phone', tablet: 'Tablet', laptop: 'Laptop' };

/** Changed on two devices: pick one (its changes are marked on the page); the other goes into Versions. */
export function TwoDrafts({ mine, other, pick, setPick, onKeep }: { mine: { words: number; at: number }; other: Other; pick: number; setPick: (n: number) => void; onKeep: () => Promise<void> }) {
    const [busy, setBusy] = useState(false);
    const here = deviceKind();
    const icon = (k: string | null) => (k === 'phone' ? <Phone /> : <Laptop />);
    const rows: [JSX.Element, string, string, number][] = [
        [icon(here), `This ${here}`, when(new Date(mine.at).toISOString()), mine.words],
        [icon(other.device), other.device ? (DEVICE_NAME[other.device] ?? 'Another device') : 'Another device', other.savedAt ? when(other.savedAt) : '', other.words],
    ];

    return (
        <>
            <div className="w-ph">
                <h2>Two drafts</h2>
            </div>
            <div className="w-two">
                {rows.map(([ic, name, at, n], i) => (
                    <button key={i} type="button" className={`w-dv${i === pick ? ' on' : ''}`} aria-pressed={i === pick} onClick={() => setPick(i)}>
                        <span className="h">
                            {ic}
                            {name}
                        </span>
                        <span>{at}</span>
                        <span>{n.toLocaleString('en-GB')} words</span>
                    </button>
                ))}
            </div>
            <div className="w-pf">
                <span className="w-note">The other goes into Versions.</span>
                <button
                    className={`k-btn sm${busy ? ' busy' : ''}`}
                    type="button"
                    aria-busy={busy}
                    onClick={async () => {
                        setBusy(true);
                        await onKeep();
                        setBusy(false);
                    }}
                >
                    <span>Keep this one</span>
                    <Ring />
                </button>
            </div>
        </>
    );
}

/** The picked draft on the page, what it has that the other doesn't marked. */
export function TwoDraftsText({ mine, other, pick }: { mine: Record<string, unknown> | null; other: Record<string, unknown>; pick: number }) {
    const r = pick === 0 ? diff(blocksOf(other as never), blocksOf(mine as never)) : diff(blocksOf(mine as never), blocksOf(other as never));

    return <div className="w-vtx settle" id="two" dangerouslySetInnerHTML={{ __html: r.h }} />;
}
