/** `srcset` lists the smaller copies with the original last; `width` and `height` are the original's pixels; `small` is the smallest copy. */
export type Cover = { src: string | null; srcset: string | null; width: number | null; height: number | null; small: string | null; color: string; dark: boolean };

/** A cover as the admin's lists draw it: the picture, its colour, and whether its lettering is dark. */
export type CoverData = Pick<Cover, 'src' | 'color' | 'dark'>;

export type WorkCard = {
    id: number;
    /** You follow it (coming soon: you'll hear when it's out). */
    following?: boolean;
    kind: 'novel' | 'story' | 'poem' | 'essay' | 'collection';
    kindLabel: string;
    tab: 'novel' | 'story' | 'poem' | 'essay';
    title: string;
    href: string;
    cover: Cover;
    isCollection: boolean;
    status: { icon: string | null; text: string };
    series: { name: string; href: string; position: number } | null;
    inPrint: string | null;
    minutes: number;
    date: string | null;
};

export type ChapterRow = { number: number; title: string | null; label: string; minutes: number; href: string; isNew: boolean };

export type Action = { label: string; href: string; style: 'solid' | 'line' | 'link' };
