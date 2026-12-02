import '../../../css/site/empty.css';
import { CSSProperties, Fragment, useLayoutEffect, useRef, useState } from 'react';
import { prefersReducedMotion } from '@/lib/motion';

const v = (vars: Record<string, string | number>) => vars as CSSProperties;

/** "Tell me when": down to the footer's newsletter, with its email field ready to type in. */
function toNewsletter() {
    const field = document.querySelector<HTMLInputElement>('#nlForm input[type="email"]');
    if (!field) {
        return;
    }
    field.scrollIntoView({ block: 'center', behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
    field.focus({ preventScroll: true });
}

/**
 * What stands in for work not out yet ("Trailing off"): the line, Tell me when, and three blush circles that run
 * off the right edge of the screen, their bottoms on the line's last baseline (on phones, a row above it).
 * `hero` fills Home's first screen; `section` sits under a page's heading.
 */
export default function OnTheirWay({ line, size }: { line: string; size: 'hero' | 'section' }) {
    const box = useRef<HTMLDivElement>(null);
    const text = useRef<HTMLHeadingElement & HTMLParagraphElement>(null);
    const end = useRef<HTMLSpanElement>(null);
    const dots = useRef<HTMLDivElement>(null);
    const [placed, setPlaced] = useState(false);
    const words = line.split(' ');

    useLayoutEffect(() => {
        const el = box.current;
        const t = text.current;
        const mark = end.current;
        const row = dots.current;
        if (!el || !t || !mark || !row) {
            return;
        }

        const place = () => {
            const b = el.getBoundingClientRect();
            const phone = window.matchMedia('(max-width:900px)').matches;
            const vw = document.documentElement.clientWidth;
            /* on narrower desks the circles shrink (to half at most) so the first one clears the line's widest row */
            row.style.removeProperty('--s');
            row.style.removeProperty('--g');
            if (!phone) {
                const css = getComputedStyle(row);
                const s0 = parseFloat(css.getPropertyValue('--s'));
                const g0 = parseFloat(css.getPropertyValue('--g'));
                const right = Math.max(...[...t.querySelectorAll<HTMLElement>('.word')].map((w) => w.getBoundingClientRect().right));
                const fit = (vw - right - 48) / (2.5 + (2 * g0) / s0);
                if (fit < s0) {
                    const s1 = Math.max(s0 / 2, fit);
                    row.style.setProperty('--s', `${s1}px`);
                    row.style.setProperty('--g', `${(s1 * g0) / s0}px`);
                }
            }
            const s = (row.firstElementChild as HTMLElement).offsetWidth;
            /* the last circle's centre sits on the screen's right edge */
            row.style.left = `${vw - b.left - row.offsetWidth + s / 2}px`;
            row.style.top = phone
                ? `${t.getBoundingClientRect().top - b.top - s - (size === 'hero' ? 64 : 44)}px`
                : `${mark.getBoundingClientRect().top - b.top - s}px`;
        };

        place();
        /* settle in once placed: a frame at rest first, so the arrival transitions */
        let frame = requestAnimationFrame(() => {
            frame = requestAnimationFrame(() => setPlaced(true));
        });
        document.fonts.ready.then(place);
        const ro = new ResizeObserver(place);
        ro.observe(el);
        window.addEventListener('resize', place);

        return () => {
            cancelAnimationFrame(frame);
            ro.disconnect();
            window.removeEventListener('resize', place);
        };
    }, [size]);

    const Line = size === 'hero' ? 'h1' : 'p';

    return (
        <div className={`${size === 'hero' ? 'wrap ' : ''}otw otw-${size}`} ref={box}>
            <div className="otw-text">
                {size === 'hero' && (
                    <div className="label" data-reveal="">
                        Soon
                    </div>
                )}
                <Line ref={text}>
                    {words.map((word, i) => (
                        <Fragment key={i}>
                            <span className="word" style={v({ '--w': i })}>
                                {word}
                            </span>
                            {i < words.length - 1 ? ' ' : null}
                        </Fragment>
                    ))}
                    <span className="otw-end" ref={end} aria-hidden="true" />
                </Line>
                <div className="acts" data-reveal="" style={v({ '--i': 4 })}>
                    <button className="btn solid" type="button" onClick={toNewsletter}>
                        Tell me when
                    </button>
                </div>
            </div>
            <div className={`otw-dots${placed ? ' in' : ''}`} ref={dots} aria-hidden="true">
                {[0, 1, 2].map((n) => (
                    <i key={n} style={v({ '--n': n })} />
                ))}
            </div>
        </div>
    );
}
