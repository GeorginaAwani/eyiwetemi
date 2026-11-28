import { useEffect, useLayoutEffect, useRef, useState } from 'react';

type Props = {
    src: string;
    /** The smaller copies, widest last (the original); absent until a picture has copies. */
    srcset?: string | null;
    /** How wide the picture is drawn at each viewport, so the browser picks a copy that is sharp there. */
    sizes?: string;
    /** The original's pixels: they keep the box before the file arrives. */
    width?: number | null;
    height?: number | null;
    alt?: string;
    /** The first picture a page shows: fetched at once, never lazily. */
    priority?: boolean;
    className?: string;
};

/**
 * A cover's picture: the browser picks the smallest copy that is sharp at its size, keeps the box before the file
 * arrives, and fades the picture in when it lands. Covers load lazily as they near the screen, except the first one.
 */
export default function CoverImage({ src, srcset, sizes, width, height, alt = '', priority = false, className }: Props) {
    const image = useRef<HTMLImageElement>(null);
    const [loaded, setLoaded] = useState(false);
    const [cropSizes, setCropSizes] = useState<string | null>(null);

    // A picture cropped to fill its box (object-fit: cover) is drawn wider than the box when it is wider in shape than
    // the box, so the copy must be picked for that width, not the box's. Measured before the browser picks a copy.
    useLayoutEffect(() => {
        const el = image.current;
        if (!el || !srcset || !width || !height) {
            setCropSizes(null);

            return;
        }
        const pick = () => {
            /* the laid-out box, not the drawn one: a reveal's passing zoom shouldn't pick a bigger copy */
            const box = { width: el.clientWidth, height: el.clientHeight };
            if (box.width === 0 || box.height === 0 || getComputedStyle(el).objectFit !== 'cover') {
                setCropSizes(null);

                return;
            }
            const drawn = Math.max(box.width, box.height * (width / height));
            setCropSizes(drawn > box.width + 1 ? `${Math.ceil(drawn)}px` : null);
        };
        pick();
        const watch = new ResizeObserver(pick);
        watch.observe(el);

        return () => watch.disconnect();
    }, [srcset, width, height]);

    // A picture the browser already has is complete before React attaches onLoad, so look once on mount and on change.
    useEffect(() => {
        const el = image.current;
        setLoaded(el !== null && el.complete && el.naturalWidth > 0);
    }, [src, srcset]);

    const classes = ['cover-img', loaded ? 'is-loaded' : '', className ?? ''].filter(Boolean).join(' ');
    // React 18 has no fetchPriority prop; the lowercase attribute reaches the DOM as written.
    const priorityAttribute = priority ? { fetchpriority: 'high' } : {};

    return (
        <img
            ref={image}
            src={src}
            srcSet={srcset ?? undefined}
            sizes={srcset ? (cropSizes ?? sizes) : undefined}
            width={width ?? undefined}
            height={height ?? undefined}
            alt={alt}
            loading={priority ? 'eager' : 'lazy'}
            decoding="async"
            {...priorityAttribute}
            className={classes}
            onLoad={() => setLoaded(true)}
        />
    );
}
