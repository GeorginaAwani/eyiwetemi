import "../../../../css/admin/people.css";
import "../../../../css/admin/newsletter.css";
import "../../../../css/admin/site.css";
import { useEffect, useRef, useState } from 'react';
import { KSelect } from '../Controls';
import { phone } from '../notes/lines';
import { prefersReducedMotion as RM } from '../../../lib/motion';
import { KINDS } from './constants';
import { I } from './icons';

/* ------------------------------------------------------------------ Preview: the real email, as a kind of reader gets it */
export function Preview({ what, onClose }: { what: 'send' | 'welcome' | null; onClose: () => void }) {
    const [kind, setKind] = useState('');
    const [wide, setWide] = useState(true);
    const [dark, setDark] = useState(false);
    const [height, setHeight] = useState(600);
    const [fade, setFade] = useState(false);
    const [shown, setShown] = useState<'send' | 'welcome'>('send');
    const dlg = useRef<HTMLDivElement>(null);
    const on = what !== null;

    useEffect(() => {
        if (!what) {
            return;
        }
        setShown(what);
        setKind('');
        setWide(!phone());
        setDark(false);
        window.setTimeout(() => (dlg.current?.querySelector('[data-v="x"]') as HTMLElement | null)?.focus(), RM() ? 0 : 200);
    }, [what]);

    function change(f: () => void) {
        if (RM()) {
            f();

            return;
        }
        setFade(true);
        window.setTimeout(() => {
            f();
            setFade(false);
        }, 160);
    }
    const src = `/newsletter/preview?${new URLSearchParams({ what: shown, kind: shown === 'send' ? kind : '', dark: dark ? '1' : '0' })}`;

    return (
        <>
            <div className={`k-scrim${on ? ' on' : ''}`} onClick={onClose} />
            <div
                className={`b-dlg nw-pv${on ? ' on' : ''}`}
                role="dialog"
                aria-modal="true"
                aria-labelledby="nwPvH"
                ref={dlg}
                {...(on ? {} : { inert: '' })}
                onKeyDown={(e) => {
                    if (e.key === 'Escape') {
                        e.stopPropagation();
                        onClose();
                    }
                }}
            >
                <button className="ad-ic x" type="button" aria-label="Close" data-v="x" onClick={onClose}>
                    {I.x18}
                </button>
                <div className="nw-pvh">
                    <h2 id="nwPvH">Preview</h2>
                    {shown === 'send' && (
                        <KSelect
                            className="cm-wsw nw-pk"
                            buttonClassName="k-sbtn cm-ws"
                            label="Seen by"
                            value={kind}
                            options={[{ value: '', label: 'Gets everything' }, ...KINDS.map(([v, l]) => ({ value: v, label: 'Gets only ' + l }))]}
                            onPick={(v) => change(() => setKind(v))}
                        />
                    )}
                    <div className="nw-seg nw-dev" role="group" aria-label="Width">
                        <button type="button" aria-pressed={wide} className={wide ? 'on' : ''} onClick={() => change(() => setWide(true))}>
                            {I.screen16}
                            <span>Wide</span>
                        </button>
                        <button type="button" aria-pressed={!wide} className={wide ? '' : 'on'} onClick={() => change(() => setWide(false))}>
                            {I.phone16}
                            <span>Phone</span>
                        </button>
                    </div>
                    <div className="nw-seg ic" role="group" aria-label="Mail app theme">
                        <button type="button" aria-label="Light" aria-pressed={!dark} className={dark ? '' : 'on'} onClick={() => change(() => setDark(false))}>
                            {I.sun16}
                        </button>
                        <button type="button" aria-label="Dark" aria-pressed={dark} className={dark ? 'on' : ''} onClick={() => change(() => setDark(true))}>
                            {I.moon16}
                        </button>
                    </div>
                </div>
                <div className={`nw-pvb${wide ? '' : ' ph'}${dark ? ' dark' : ''}`} id="nwPvB">
                    {on && (
                        <iframe
                            className={`nw-frame${fade ? ' out' : ''}`}
                            title="Email preview"
                            src={src}
                            style={{ height, colorScheme: dark ? 'dark' : 'light' }}
                            onLoad={(e) => {
                                const d = (e.currentTarget as HTMLIFrameElement).contentDocument;
                                if (d) {
                                    setHeight(Math.max(200, d.documentElement.scrollHeight));
                                }
                            }}
                        />
                    )}
                </div>
            </div>
        </>
    );
}
