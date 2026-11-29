import { RefObject, useEffect, useRef } from 'react';

/** Something a dismiss counts as inside: a ref, an element, or nothing (which is skipped). */
export type DismissEdge = RefObject<Element | null> | Element | null | undefined;

export type DismissOptions = {
    /** Escape dismisses. Default true. */
    escape?: boolean;
    /** A press outside the edges dismisses: 'mousedown' (default), 'click', or false for no outside dismiss. */
    outside?: 'mousedown' | 'click' | false;
    /** Listen only while this holds, e.g. while the popover is open. Default true. */
    when?: boolean;
    /** A CSS selector for elements that count as inside, for triggers that have no ref. */
    ignore?: string;
    /** Skip Escape while an element matching this selector is in the document, e.g. an open select. */
    escapeUnless?: string;
};

/**
 * Closes a popover or dialog on Escape and on a press outside it. `onDismiss` gets the reason, so focus can go back to
 * the trigger for Escape only. Listens on the document in the bubble phase; the callback and edges are read at event
 * time, so the caller's current state is always the one used.
 */
export function useDismiss(
    edges: DismissEdge | DismissEdge[],
    onDismiss: (reason: 'escape' | 'outside') => void,
    { escape = true, outside = 'mousedown', when = true, ignore, escapeUnless }: DismissOptions = {},
): void {
    const latest = useRef({ edges, onDismiss });

    useEffect(() => {
        latest.current = { edges, onDismiss };
    });

    useEffect(() => {
        if (!when) {
            return;
        }
        const isInside = (target: Node): boolean => {
            const list = Array.isArray(latest.current.edges) ? latest.current.edges : [latest.current.edges];
            if (list.some((edge) => (edge instanceof Element ? edge : edge?.current)?.contains(target))) {
                return true;
            }

            return !!ignore && target instanceof Element && target.closest(ignore) !== null;
        };
        const onKey = (e: KeyboardEvent) => {
            if (e.key !== 'Escape' || (escapeUnless && document.querySelector(escapeUnless))) {
                return;
            }
            latest.current.onDismiss('escape');
        };
        const onPress = (e: MouseEvent) => {
            if (!isInside(e.target as Node)) {
                latest.current.onDismiss('outside');
            }
        };
        if (escape) {
            document.addEventListener('keydown', onKey);
        }
        if (outside) {
            document.addEventListener(outside, onPress);
        }

        return () => {
            document.removeEventListener('keydown', onKey);
            if (outside) {
                document.removeEventListener(outside, onPress);
            }
        };
    }, [when, escape, outside, ignore, escapeUnless]);
}
