import { useRef, useState } from 'react';
import { Unfold, wait } from '../Controls';
import { BoxTick } from '../Icons';
import { heading } from '../../../lib/headings';
import { prefersReducedMotion } from '../../../lib/motion';
import { STYLES, PART_WORDS, cap } from './options';
import { Settings, FormProps } from './types';

/* ---------------------------------------------------------------- parts */
export function PartsField({ w, set, later }: { w: Settings; set: FormProps['set']; later: FormProps['later'] }) {
    const standard = PART_WORDS.includes(w.partWord);
    const [other, setOther] = useState(!standard);
    const [otherWord, setOtherWord] = useState(standard ? '' : w.partWord);
    const [swap, setSwap] = useState(false);
    const other_ = useRef<HTMLInputElement>(null);

    async function pickStyle(v: string) {
        setSwap(true);
        await wait(prefersReducedMotion() ? 0 : 160);
        set({ partStyle: v }, { part_style: v });
        setSwap(false);
    }

    return (
        <div className="k-f nov" id="f-pt">
            <span className="k-fl" id="l-pt">
                Parts
            </span>
            <span className="k-fl k-sub" id="l-pw">
                Call them
            </span>
            <div className="k-pills" role="radiogroup" aria-labelledby="l-pw">
                {[...PART_WORDS, ''].map((v) => (
                    <label className="k-pill" key={v || 'other'}>
                        <input
                            type="radio"
                            name="pw"
                            value={v}
                            checked={v ? !other && w.partWord === v : other}
                            onChange={() => {
                                if (!v) {
                                    setOther(true);
                                    window.setTimeout(() => other_.current?.focus(), prefersReducedMotion() ? 0 : 200);
                                    if (otherWord.trim()) {
                                        set({ partWord: otherWord.trim() }, { part_word: otherWord.trim() });
                                    }

                                    return;
                                }
                                setOther(false);
                                set({ partWord: v }, { part_word: v });
                            }}
                        />
                        <span>{v || 'Other'}</span>
                    </label>
                ))}
            </div>
            <Unfold show={other} id="pwU">
                <span className="k-in sm">
                    <input
                        ref={other_}
                        placeholder="What you call them, e.g. Movement"
                        autoComplete="off"
                        aria-label="What you call them"
                        value={otherWord}
                        onChange={(e) => {
                            setOtherWord(e.target.value);
                            const v = e.target.value.trim().replace(/\s+/g, ' ');
                            if (v) {
                                set({ partWord: cap(v) });
                                later('part_word', 400, { part_word: v });
                            }
                        }}
                    />
                </span>
            </Unfold>
            <span className="k-fl k-sub" id="l-ps">
                Numbers
            </span>
            <div className="k-tiles" role="radiogroup" aria-labelledby="l-ps" id="psT">
                {STYLES.map((s) => (
                    <label className="k-tile" key={s}>
                        <input type="radio" name="ps" value={s} checked={w.partStyle === s} onChange={() => pickStyle(s)} />
                        <span>{heading(2, w.partWord || 'Part', s)}</span>
                    </label>
                ))}
            </div>
            <label className="ad-cb k-cbx">
                <input type="checkbox" checked={w.showPartNumbers} onChange={(e) => set({ showPartNumbers: e.target.checked }, { show_part_numbers: e.target.checked })} />
                <span className="ad-box">
                    <BoxTick />
                </span>
                Show part numbers
            </label>
            <div className="k-hprev" aria-hidden="true">
                <Unfold show={w.showPartNumbers}>
                    <span className={`k-hn${swap ? ' sw' : ''}`}>{heading(2, w.partWord || 'Part', w.partStyle)}</span>
                </Unfold>
                <span className="k-ht">Lanterns</span>
                <span className="k-pd">Paper, matches, and everything nobody says out loud.</span>
            </div>
        </div>
    );
}
