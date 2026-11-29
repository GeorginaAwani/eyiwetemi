import { useState } from 'react';
import { Unfold, wait } from '../Controls';
import { BoxTick } from '../Icons';
import { heading } from '../../../lib/headings';
import { prefersReducedMotion } from '../../../lib/motion';
import { STYLES } from './options';
import { Settings, FormProps } from './types';

/* ---------------------------------------------------------------- chapter headings */
export function HeadingsField({ w, set }: { w: Settings; set: FormProps['set'] }) {
    const [swap, setSwap] = useState(false);

    async function pick(v: string) {
        setSwap(true);
        await wait(prefersReducedMotion() ? 0 : 160);
        set({ headingStyle: v }, { heading_style: v });
        setSwap(false);
    }

    return (
        <div className="k-f nov" id="f-hd">
            <span className="k-fl" id="l-hd">
                Chapter headings
            </span>
            <div className="k-tiles" role="radiogroup" aria-labelledby="l-hd">
                {STYLES.map((s) => (
                    <label className="k-tile" key={s}>
                        <input type="radio" name="hd" value={s} checked={w.headingStyle === s} onChange={() => pick(s)} />
                        <span>{heading(12, 'Chapter', s)}</span>
                    </label>
                ))}
            </div>
            <label className="ad-cb k-cbx">
                <input type="checkbox" checked={w.showChapterTitles} onChange={(e) => set({ showChapterTitles: e.target.checked }, { show_chapter_titles: e.target.checked })} />
                <span className="ad-box">
                    <BoxTick />
                </span>
                Show chapter titles
            </label>
            <label className="ad-cb k-cbx">
                <input type="checkbox" checked={w.showPov} onChange={(e) => set({ showPov: e.target.checked }, { show_pov: e.target.checked })} />
                <span className="ad-box">
                    <BoxTick />
                </span>
                Show POV to readers
            </label>
            <div className="k-hprev" aria-hidden="true">
                <span className={`k-hn${swap ? ' sw' : ''}`}>{heading(1, 'Chapter', w.headingStyle)}</span>
                <Unfold show={w.showChapterTitles}>
                    <span className="k-ht">The last warm day</span>
                </Unfold>
            </div>
        </div>
    );
}
