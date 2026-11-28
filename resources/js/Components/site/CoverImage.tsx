import { useEffect, useRef, useState } from 'react';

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
            sizes={srcset ? sizes : undefined}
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
