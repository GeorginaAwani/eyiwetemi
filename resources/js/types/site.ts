export type SiteChrome = {
    email: string;
    line: string;
    links: { network: string; url: string }[];
    library: { all: number; novel: number; story: number; poem: number; essay: number };
};

export type Notice = { id: number; text: string; href: string | null; go: string | null };

/** Which view the sign-in card is on. */
export type View = 'main' | 'google' | 'forgot' | 'reset';

/** What the server hands the card on arrival: back from Google, a reset link, a private page, or an error. */
export type SignInFlash = {
    view: View;
    why?: string;
    error?: string;
    google?: { name: string; email: string; username: string };
    reset?: { token: string; email: string };
} | null;

/** Which header item is the page you're on. */
export type Section = 'about' | 'library' | 'notes';

/** Which footer link is the page you're on. */
export type FooterPage = 'about' | 'notes' | 'in-print' | 'rss' | 'privacy' | 'terms';
