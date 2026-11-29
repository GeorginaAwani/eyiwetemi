import "../../../../css/admin/write.css";
import "../../../../css/admin/newsletter.css";
import { useEffect, useRef, useState } from 'react';
import { Unfold } from '../Controls';
import { Alert, Music } from '../Icons';
import { json } from '../../../lib/http';
import { prefersReducedMotion } from '../../../lib/motion';
import { useDismiss } from '../../../lib/useDismiss';
import { Soundtrack, SaveState } from './types';

/** Soundtrack: a YouTube or Spotify link for this chapter; its title shows once saved. */
export function SoundtrackField({ initial, url, setSave }: { initial: Soundtrack; url: string; setSave: (s: SaveState) => void }) {
    const [track, setTrack] = useState<Soundtrack>(initial);
    const [open, setOpen] = useState(false);
    const [value, setValue] = useState('');
    const [bad, setBad] = useState('');
    const pop = useRef<HTMLDivElement>(null);
    const input = useRef<HTMLInputElement>(null);
    const button = useRef<HTMLButtonElement>(null);

    useDismiss([pop, button], () => setOpen(false), { escape: false, outside: 'click', when: open });

    useEffect(() => {
        if (!open) {
            return;
        }
        setValue(track?.url ?? '');
        setBad('');
        const t = window.setTimeout(() => input.current?.focus(), prefersReducedMotion() ? 0 : 120);

        return () => window.clearTimeout(t);
    }, [open]);

    async function store(link: string) {
        const u = link.trim();
        if (u && !/^https:\/\/(www\.|m\.|music\.)?(youtube\.com|youtu\.be|open\.spotify\.com)\//i.test(u)) {
            setBad('Paste a YouTube or Spotify link.');
            if (!prefersReducedMotion()) {
                pop.current?.animate([{ translate: '0' }, { translate: '-6px' }, { translate: '5px' }, { translate: '-3px' }, { translate: '0' }], { duration: 360 });
            }

            return;
        }
        setOpen(false);
        setSave('saving');
        const { status, data } = await json<{ soundtrack: Soundtrack }>('PATCH', url, { soundtrack: u || null });
        if (status !== 200) {
            setSave('bad');

            return;
        }
        setTrack(data.soundtrack ?? null);
        setSave('saved');
        button.current?.focus();
    }

    return (
        <div className="wc-sndw">
            <button
                ref={button}
                type="button"
                className="wc-snd"
                id="sndB"
                aria-expanded={open}
                onClick={(e) => {
                    e.nativeEvent.stopImmediatePropagation();
                    setOpen(!open);
                }}
            >
                <Music />
                <span className={`wc-ed${track ? '' : ' w-phx'}`} id="sndL">
                    {track?.label ?? 'Soundtrack'}
                </span>
            </button>
            <div ref={pop} className={`w-sndp${open ? ' open' : ''}`} id="sndP" role="dialog" aria-label="Soundtrack" onClick={(e) => e.nativeEvent.stopImmediatePropagation()}>
                <div className="k-f">
                    <label className="k-fl" htmlFor="sndI">
                        Soundtrack
                    </label>
                    <span className={`k-in${bad ? ' bad' : ''}`} id="sndIn">
                        <input
                            ref={input}
                            id="sndI"
                            placeholder="Paste a YouTube or Spotify link"
                            autoComplete="off"
                            spellCheck={false}
                            value={value}
                            onChange={(e) => {
                                setValue(e.target.value);
                                setBad('');
                            }}
                            onKeyDown={(e) => {
                                if (e.key === 'Enter') {
                                    e.preventDefault();
                                    store(value);
                                }
                                if (e.key === 'Escape') {
                                    setOpen(false);
                                    button.current?.focus();
                                }
                            }}
                        />
                    </span>
                </div>
                <Unfold show={!!bad} id="sndE">
                    <div className="k-err" style={{ marginTop: 10 }}>
                        <p>
                            <Alert />
                            <span>{bad || 'Paste a YouTube or Spotify link.'}</span>
                        </p>
                    </div>
                </Unfold>
                <div className="acts">
                    <button className="w-act" type="button" id="sndR" onClick={() => store('')}>
                        Remove
                    </button>
                    <button className="k-btn line sm" type="button" id="sndS" onClick={() => store(value)}>
                        <span>Save</span>
                    </button>
                </div>
            </div>
        </div>
    );
}
