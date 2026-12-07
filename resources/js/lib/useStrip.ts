import { useCallback, useRef } from 'react';
import { prefersReducedMotion } from './motion';

/**
 * A one-line row of pills that may be wider than its column: it scrolls sideways instead of pushing the page wide.
 * The edge with more pills behind it fades (classes `fl` / `fr`), a mouse wheel scrolls it sideways while it can,
 * and the picked pill is brought into view. Returns a ref callback for the strip element.
 */
export function useStrip() {
    const stop = useRef<() => void>(() => {});

    return useCallback((el: HTMLElement | null) => {
        stop.current();
        if (!el) {
            return;
        }

        const edges = () => {
            el.classList.toggle('fl', el.scrollLeft > 2);
            el.classList.toggle('fr', el.scrollLeft + el.clientWidth < el.scrollWidth - 2);
        };
        const wheel = (e: WheelEvent) => {
            if (Math.abs(e.deltaY) <= Math.abs(e.deltaX) || el.scrollWidth <= el.clientWidth) {
                return;
            }
            const room = e.deltaY > 0 ? el.scrollWidth - el.clientWidth - el.scrollLeft : el.scrollLeft;
            if (room <= 0) {
                return;
            }
            e.preventDefault();
            el.scrollLeft += e.deltaY;
        };
        const picked = (e: Event) => {
            const pill = (e.target as HTMLElement).closest('label');
            pill?.scrollIntoView({ inline: 'nearest', block: 'nearest', behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
        };

        const resized = new ResizeObserver(edges);
        resized.observe(el);
        const changed = new MutationObserver(edges);
        changed.observe(el, { childList: true, subtree: true, characterData: true });
        el.addEventListener('scroll', edges, { passive: true });
        el.addEventListener('wheel', wheel, { passive: false });
        el.addEventListener('change', picked);
        edges();

        stop.current = () => {
            resized.disconnect();
            changed.disconnect();
            el.removeEventListener('scroll', edges);
            el.removeEventListener('wheel', wheel);
            el.removeEventListener('change', picked);
        };
    }, []);
}
