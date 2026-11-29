import { Notice, SignInFlash, SiteChrome } from './site';
import { NewWorkChoices, NowRow } from './admin';

/** You, when you're signed in. */
export interface User {
    id: number;
    name: string;
    username: string;
    email: string;
    avatar_seed: string;
    /** Notifications you haven't read: the bell's rose dot. */
    unread: number;
    /** Your reading defaults, so a new device opens chapters the way you set them. */
    reading: { size: number; font: 'serif' | 'sans'; width: 'narrow' | 'wide'; lines: 'close' | 'airy'; theme: string };
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User | null;
    };
    site: SiteChrome;
    /** On the public site only: null when there is no flash to show. */
    signin?: SignInFlash;
    notice: Notice | null;
    /** The admin shell's props. The public site doesn't send them, and the admin's lazy ones may be left out of a partial reload. */
    siteUrl?: string;
    writingNow?: NowRow[];
    newWork?: NewWorkChoices | null;
    commentsNew?: number;
};
