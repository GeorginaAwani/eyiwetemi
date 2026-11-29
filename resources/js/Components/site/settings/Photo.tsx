import { useEffect, useRef, useState } from 'react';
import Bloom from '@/Components/site/Bloom';
import { prefersReducedMotion } from '@/lib/motion';
import { SHUFFLE } from '@/Components/site/settings/icons';

/** Your Bloom: Shuffle opens a new one in the same place, over the old one, which fades. */
export function Photo({ seed, onShuffle }: { seed: string; onShuffle: () => void }) {
    const [layers, setLayers] = useState([{ seed, key: 0 }]);
    const n = useRef(0);
    useEffect(() => {
        setLayers((all) => (all[all.length - 1].seed === seed ? all : [...all.slice(-1), { seed, key: ++n.current }]));
    }, [seed]);
    const box = useRef<HTMLSpanElement>(null);
    useEffect(() => {
        if (layers.length < 2 || !box.current) {
            return;
        }
        const [oldEl, newEl] = [...box.current.children] as HTMLElement[];
        const still = prefersReducedMotion();
        const ease = 'cubic-bezier(.22,1,.36,1)';
        newEl.animate(
            still
                ? [{ opacity: 0 }, { opacity: 1 }]
                : [
                      { opacity: 0, transform: 'scale(.55)', filter: 'blur(6px)' },
                      { opacity: 1, transform: 'none', filter: 'blur(0)' },
                  ],
            { duration: still ? 300 : 640, easing: ease },
        ).onfinish = () => setLayers((all) => all.slice(-1));
        oldEl.animate([{ opacity: 1 }, { opacity: 0 }], { duration: still ? 300 : 460, easing: ease, fill: 'forwards' });
    }, [layers]);

    return (
        <span className="pf-sv">
            <span ref={box} style={{ display: 'grid', width: 56, height: 56 }}>
                {layers.map((l) => (
                    <span key={l.key} style={{ gridArea: '1/1' }}>
                        <Bloom seed={l.seed} size={56} />
                    </span>
                ))}
            </span>
            <button type="button" className="pf-shuf" onClick={onShuffle}>
                {SHUFFLE}
                Shuffle
            </button>
        </span>
    );
}
