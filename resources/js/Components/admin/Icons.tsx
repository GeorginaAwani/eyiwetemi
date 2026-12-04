import { ReactNode } from 'react';

/**
 * The admin's icons. Every drawing lives here once: pages and the icon tables they keep import from this file.
 *
 * A stroke icon is a 24-unit box with its drawing in it, stroked in currentColor with round caps. Its size and stroke
 * width default to how it is drawn most often. `join` defaults to how that icon has always been drawn (some leave out
 * the round line join), so every existing use renders exactly as before; pass it to change it.
 *
 * Every icon here is decorative: it carries `decorative` (aria-hidden and focusable="false"), so screen readers skip it.
 * A control whose only content is an icon gets its name from an aria-label on the control, not from the icon.
 */
export { CloudOff } from '../site/Offline';

/** Attributes every decorative admin icon carries: hidden from assistive tech and never focusable. */
export const decorative = { 'aria-hidden': 'true', focusable: 'false' } as const;

export type IconProps = { size?: number; width?: number; join?: boolean };
type Stroke = { size: number; width?: number; join?: boolean };

const stroke = (drawing: ReactNode, defaults: Stroke) =>
    ({ size = defaults.size, width = defaults.width ?? 1.8, join = defaults.join ?? true }: IconProps = {}) => (
        <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeLinecap="round" strokeLinejoin={join ? 'round' : undefined} strokeWidth={width} {...decorative}>
            {drawing}
        </svg>
    );

/* ---------- navigation and the page furniture ---------- */
export const Desk = stroke(<path d="M3 10h18M5 10v10M19 10v10M8 10V6.5A2.5 2.5 0 0 1 10.5 4h3A2.5 2.5 0 0 1 16 6.5V10" />, { size: 19 });
export const Book = stroke(<><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" /><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" /></>, { size: 16 });
export const Sheet = stroke(<><path d="M6 3h9l4 4v14H6z" /><path d="M14 3v5h5" /></>, { size: 19 });
export const Bubble = stroke(<path d="M5 18.5V6.5A1.5 1.5 0 0 1 6.5 5h11A1.5 1.5 0 0 1 19 6.5v8a1.5 1.5 0 0 1-1.5 1.5H9z" />, { size: 19 });
export const People = stroke(<><circle cx="9" cy="8" r="3.2" /><path d="M3.5 19c.6-3.2 2.8-5 5.5-5s4.9 1.8 5.5 5M15.5 5.2a3 3 0 0 1 0 5.6M17.5 14.3c1.7.6 2.7 2.2 3 4.7" /></>, { size: 19 });
export const Trend = stroke(<><path d="M4 17l5-5 4 3 7-8" /><path d="M4 20h16" /></>, { size: 19 });
export const Mail = stroke(<><rect x="3" y="5" width="18" height="14" rx="2" /><path d="m3.5 6.5 8.5 6.5 8.5-6.5" /></>, { size: 18 });
export const Key = stroke(<><circle cx="7.5" cy="15.5" r="4" /><path d="m10.4 12.6 9.1-9.1M16.5 6.5l2.5 2.5M14 9l2 2" /></>, { size: 18 });
export const Globe =stroke(<><circle cx="12" cy="12" r="9" /><path d="M3 12h18M12 3c2.6 2.6 3.8 5.6 3.8 9s-1.2 6.4-3.8 9c-2.6-2.6-3.8-5.6-3.8-9S9.4 5.6 12 3z" /></>, { size: 18, width: 2 });
export const Chevron = stroke(<path d="m6 9 6 6 6-6" />, { size: 18 });
export const External = stroke(<path d="M7 17 17 7M8 7h9v9" />, { size: 14, width: 1.9 });
export const Tick = stroke(<path pathLength="1" d="m5 12.5 4.5 4.5L19 7" />, { size: 14, width: 3 });
export const Next = stroke(<path d="M5 12h14M13 6l6 6-6 6" />, { size: 20, width: 2 });
export const Clock = stroke(<><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></>, { size: 20, join: false });
export const Back = stroke(<path d="m15 18-6-6 6-6" />, { size: 18, width: 1.9 });
export const BackSmall = (p: IconProps) => <Back size={16} width={2} {...p} />;
export const Alert = stroke(<><circle cx="12" cy="12" r="9" /><path d="M12 7.5v5.5M12 16.4v.1" /></>, { size: 16, width: 2, join: false });
export const Eye = stroke(<><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" /><circle cx="12" cy="12" r="3" /></>, { size: 20, width: 1.7 });
export const EyeOff = stroke(<><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z" /><circle cx="12" cy="12" r="3" /><path d="M4 4l16 16" /></>, { size: 20, width: 1.7 });
export const Pen = stroke(<><path d="M4 20h4L19 9l-4-4L4 16z" /><path d="m13.5 6.5 4 4" /></>, { size: 18, width: 2 });
export const Plus = stroke(<path d="M12 5v14M5 12h14" />, { size: 17 });
export const Heart = stroke(<path d="M12 20s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.3a4.3 4.3 0 0 1 7.5 2.5C19.5 15.4 12 20 12 20z" />, { size: 15 });
export const Broken = stroke(<><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-2.4-6.8" /><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 2.4 6.8" /><path d="M4 4l3 3M20 20l-3-3" /></>, { size: 16 });
export const Pin = stroke(<><path d="M9 4h6l-1 5 3.5 3.5h-11L10 9z" /><path d="M12 12.5V20" /></>, { size: 16 });
export const Lock = stroke(<><rect x="5" y="11" width="14" height="9" rx="2" /><path d="M8 11V8a4 4 0 0 1 8 0v3" /></>, { size: 16 });
export const Draft = stroke(<path d="M4 20h4L19 9l-4-4L4 16z" strokeDasharray="3 2.4" />, { size: 16 });
export const Done = stroke(<><circle cx="12" cy="12" r="9" /><path d="m8 12.5 2.8 2.8L16.5 9.5" /></>, { size: 16 });
export const Search = stroke(<><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></>, { size: 18 });
export const Close = stroke(<path d="M6 6l12 12M18 6 6 18" />, { size: 20 });
export const Phone = stroke(<><rect x="7" y="2.5" width="10" height="19" rx="2.5" /><path d="M11 18.5h2" /></>, { size: 16 });
export const Laptop = stroke(<><rect x="4" y="5" width="16" height="11" rx="1.5" /><path d="M2 19h20" /></>, { size: 16 });
export const Saved = stroke(<path d="m5 12.5 4.5 4.5L19 7" />, { size: 15, width: 2.4 });
export const BoxTick = stroke(<path d="m5 12.5 4.5 4.5L19 7.5" pathLength="1" />, { size: 14, width: 3 });

/* ---------- the notes and writing screens ---------- */
export const Photo = stroke(<><rect x="3.5" y="5" width="17" height="14" rx="2" /><circle cx="9" cy="10" r="1.6" /><path d="m4 17 5-5 4 4 2.5-2.5L20 17" /></>, { size: 18 });
export const Bell = stroke(<><path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15z" /><path d="M10 20.5a2.2 2.2 0 0 0 4 0" /></>, { size: 18 });
export const BellOff = stroke(<><path d="M3 3l18 18" /><path d="M8.3 5.9A6 6 0 0 1 18 11v4.2M16.5 18H4.5L6 16v-5c0-.9.2-1.7.5-2.5" /><path d="M10 20.5a2.2 2.2 0 0 0 4 0" /></>, { size: 18 });
export const LinkIcon = stroke(<><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1" /><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1" /></>, { size: 18 });
export const Trash = stroke(<path d="M4 7h16M9 7V4.5h6V7M6.5 7l1 13h9l1-13" />, { size: 17 });
export const Check = stroke(<path d="m5 12.5 4.5 4.5L19 7.5" />, { size: 17 });
export const CloudSlash = stroke(<><path d="M3 3l18 18" /><path d="M7 18h10.5a3.5 3.5 0 0 0 1.2-6.8A6 6 0 0 0 8.7 7.3M5.2 9.8A4.2 4.2 0 0 0 7 18" /></>, { size: 15 });
export const PenOutline = stroke(<path d="M4 20h4L19 9l-4-4L4 16z" />, { size: 15 });
export const AlertDot = stroke(<><circle cx="12" cy="12" r="9" /><path d="M12 7.5v5.5M12 16.5v.01" /></>, { size: 15, width: 2 });
export const Pause = stroke(<><rect x="6.5" y="5" width="3.5" height="14" rx="1" /><rect x="14" y="5" width="3.5" height="14" rx="1" /></>, { size: 15 });
export const Play = stroke(<path d="M8 5.5v13l10.5-6.5z" />, { size: 16 });
export const Minus = stroke(<path d="M6 12h12" />, { size: 16 });
export const Send = stroke(<path d="M21 3 10.5 13.5M21 3l-6.5 18-4-7.5L3 9.5z" />, { size: 16 });
export const Bounce = stroke(<><path d="M4 8h11a5 5 0 0 1 0 10H9" /><path d="M8 4 4 8l4 4" /></>, { size: 14 });
export const Stop = stroke(<><circle cx="12" cy="12" r="8.5" /><path d="M6 6l12 12" /></>, { size: 14 });
export const EyeWide = stroke(<><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z" /><circle cx="12" cy="12" r="3" /></>, { size: 17 });
export const Undo = stroke(<><path d="M9 7 4 12l5 5" /><path d="M4 12h11a5 5 0 0 1 0 10h-2" /></>, { size: 16 });
export const Screen = stroke(<><rect x="3" y="4.5" width="18" height="12" rx="1.8" /><path d="M9 20h6M12 16.5V20" /></>, { size: 16 });
export const Mobile = stroke(<><rect x="7" y="3" width="10" height="18" rx="2.2" /><path d="M11 18h2" /></>, { size: 16 });
export const Sun = stroke(<><circle cx="12" cy="12" r="4" /><path d="M12 2.5v2M12 19.5v2M4.6 4.6 6 6M18 18l1.4 1.4M2.5 12h2M19.5 12h2M4.6 19.4 6 18M18 6l1.4-1.4" /></>, { size: 16 });
export const Moon = stroke(<path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z" />, { size: 16 });

/* ---------- the site screens ---------- */
export const History = stroke(<><path d="M3.5 12a8.5 8.5 0 1 0 2.6-6.1" /><path d="M3.5 4.5v4h4" /><path d="M12 8v4.5l3 2" /></>, { size: 15 });
export const GripDots = stroke(<><circle cx="9" cy="6.5" r="1.1" /><circle cx="15" cy="6.5" r="1.1" /><circle cx="9" cy="12" r="1.1" /><circle cx="15" cy="12" r="1.1" /><circle cx="9" cy="17.5" r="1.1" /><circle cx="15" cy="17.5" r="1.1" /></>, { size: 15 });
export const BookSpine = stroke(<><path d="M5 4.5h11a3 3 0 0 1 3 3v12H8a3 3 0 0 1-3-3z" /><path d="M5 16.5a3 3 0 0 1 3-3h11" /></>, { size: 15 });
export const DeskTable = stroke(<><path d="M3 9.5h18" /><path d="M5 9.5V20M19 9.5V20" /><path d="M7 9.5V5.5h10v4" /></>, { size: 17 });
export const QuoteMark = stroke(<path d="M5 17c0-4 1-7 5-9M14 17c0-4 1-7 5-9" />, { size: 15 });
export const Upload = stroke(<path d="M12 16V5m-5 5 5-5 5 5M5 20h14" />, { size: 16 });
export const Crop = stroke(<><path d="M7 3v14h14" /><path d="M3 7h14v14" /></>, { size: 16 });
export const Website = stroke(<><circle cx="12" cy="12" r="8.5" /><path d="M3.5 12h17M12 3.5c2.4 2.5 3.4 5.3 3.4 8.5s-1 6-3.4 8.5c-2.4-2.5-3.4-5.3-3.4-8.5s1-6 3.4-8.5z" /></>, { size: 14 });
export const ExternalArrow = stroke(<path d="M8 16 16 8M9.5 8H16v6.5" />, { size: 14, width: 2 });
export const Calendar = stroke(<><rect x="3.5" y="5" width="17" height="15" rx="2" /><path d="M3.5 10h17M8 3v4M16 3v4" /></>, { size: 15 });
export const PhotoKit = stroke(<><rect x="3.5" y="4.5" width="17" height="15" rx="2" /><circle cx="9" cy="10" r="1.8" /><path d="m20.5 16-5-5L6 19.5" /></>, { size: 15 });
export const Chain = stroke(<><path d="M10 14a4.5 4.5 0 0 0 6.4 0l3-3a4.5 4.5 0 0 0-6.4-6.4l-1 1" /><path d="M14 10a4.5 4.5 0 0 0-6.4 0l-3 3a4.5 4.5 0 0 0 6.4 6.4l1-1" /></>, { size: 15 });
export const Notify = stroke(<><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9" /><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0" /></>, { size: 15 });

/* ---------- people, comments and reviewers ---------- */
export const EyeOffSoft = stroke(<><path d="M3 3l18 18" /><path d="M10.6 6.1A9.8 9.8 0 0 1 12 6c5 0 8.5 4.4 9.5 6-.4.7-1.3 1.9-2.6 3.1M6.4 7.6C4.5 8.9 3.1 10.8 2.5 12c1 1.6 4.5 6 9.5 6 1.6 0 3-.4 4.3-1" /><path d="M9.9 10a3 3 0 0 0 4.2 4.1" /></>, { size: 17 });
export const EyeSoft = stroke(<><path d="M2.5 12C3.5 10.4 7 6 12 6s8.5 4.4 9.5 6c-1 1.6-4.5 6-9.5 6s-8.5-4.4-9.5-6z" /><circle cx="12" cy="12" r="3" /></>, { size: 17 });
export const Forward = stroke(<path d="M5 12h13M13 6l6 6-6 6" />, { size: 19 });
export const Launch = stroke(<path d="M8 16 16 8M9 8h7v7" />, { size: 15 });
export const Reply = stroke(<><path d="M9 7 4 12l5 5" /><path d="M4 12h10a6 6 0 0 1 6 6" /></>, { size: 17 });
export const Envelope = stroke(<><rect x="3" y="5.5" width="18" height="13" rx="2" /><path d="m3.5 7 8.5 6 8.5-6" /></>, { size: 17 });

/* ---------- the editor ---------- */
export const Quote = stroke(<path d="M5 11h4v6H5zM5 11c0-3.2 1.3-5 4-6M14 11h4v6h-4zM14 11c0-3.2 1.3-5 4-6" />, { size: 18 });
export const Footnote = stroke(<><path d="M3.5 18h10M3.5 13h10M3.5 8h7" /><path d="M16.5 6l2.2-1.6v7.1" /></>, { size: 18 });
export const List = stroke(<><path d="M9 6.5h11M9 12h11M9 17.5h11" /><circle cx="4.6" cy="6.5" r="1" fill="currentColor" /><circle cx="4.6" cy="12" r="1" fill="currentColor" /><circle cx="4.6" cy="17.5" r="1" fill="currentColor" /></>, { size: 18 });
export const Picture = stroke(<><rect x="3" y="5" width="18" height="14" rx="2" /><circle cx="9" cy="10" r="1.6" /><path d="m21 16-5-5-9 8" /></>, { size: 18 });
export const Break = stroke(<><path d="M3 12h6.5M14.5 12H21" /><circle cx="12" cy="12" r="1.3" fill="currentColor" /></>, { size: 18 });
export const Full = stroke(<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5" />, { size: 20 });
export const Music = stroke(<><path d="M9 18V6l10-2v12" /><circle cx="6.5" cy="18" r="2.5" /><circle cx="16.5" cy="16" r="2.5" /></>, { size: 15 });
export const Chapters = stroke(<path d="M8 6.5h12M8 12h12M8 17.5h12M4 6.5h.5M4 12h.5M4 17.5h.5" />, { size: 19 });
export const Versions = stroke(<><path d="M3.6 12a8.4 8.4 0 1 0 2.6-6.1" /><path d="M3.4 4.2v4.2h4.2" /><path d="M12 8v4.2l2.8 1.8" /></>, { size: 19 });
export const Grip = stroke(<path d="M5 9h14M5 15h14" />, { size: 18 });
export const Pov = stroke(<><circle cx="12" cy="8" r="3.4" /><path d="M5 20c.8-3.6 3.6-5.6 7-5.6s6.2 2 7 5.6" /></>, { size: 15 });
export const Lines = stroke(<path d="M5 5h14M5 10h14M5 15h9" />, { size: 19 });
export const Sweep = stroke(<><path d="M4 20 14.5 9.5" /><path d="M16 3.5v3M16 11.5v3M19.5 9h-3M12.5 9h3" /><path d="M8 4.5v2M7 5.5h2" /></>, { size: 15 });
export const Plan = stroke(<><path d="M4 6h16M4 12h10M4 18h13" /><circle cx="18" cy="12" r="1.2" fill="currentColor" /></>, { size: 19 });
export const Location = stroke(<><path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11z" /><circle cx="12" cy="10" r="2.3" /></>, { size: 17 });

/* ---------- social marks on the stats page ---------- */
export const XMark = stroke(<><path d="M4.5 4h4.2L19.5 20h-4.2z" /><path d="M19 4l-5.9 6.8M5 20l5.9-6.8" /></>, { size: 17 });
export const InstagramMark = stroke(<><rect x="3.8" y="3.8" width="16.4" height="16.4" rx="4.8" /><circle cx="12" cy="12" r="3.9" /><circle cx="17.1" cy="6.9" r=".6" fill="currentColor" /></>, { size: 17 });
export const GoodreadsMark = stroke(<><circle cx="11.5" cy="10" r="4.6" /><path d="M16.1 4.5v9.8a5 5 0 0 1-9.4 2.4" /></>, { size: 17 });
export const TikTokMark = stroke(<><path d="M13.5 3.8v11a3.6 3.6 0 1 1-3.6-3.6" /><path d="M13.5 3.8c.5 2.8 2.4 4.4 5.3 4.6" /></>, { size: 17 });
export const FacebookMark = stroke(<path d="M14.5 21v-7.5h2.6l.4-3h-3V8.6c0-.9.3-1.5 1.6-1.5h1.6V4.4a20 20 0 0 0-2.4-.1c-2.4 0-4 1.4-4 4.1v2.1H8.6v3h2.7V21" />, { size: 17 });
export const GoogleMark = stroke(<><path d="M20 12.2a8 8 0 1 1-2.4-5.7" /><path d="M20 12.2h-7.6" /></>, { size: 17 });
export const WhatsAppMark = stroke(<><path d="M4 20l1.2-4.1A8.3 8.3 0 1 1 8.4 19z" /><path d="M9 8.6c0 3.4 2.9 6.4 6.4 6.4l1.1-1.6-2-1-1 .9a5 5 0 0 1-2.8-2.8l.9-1-1-2z" /></>, { size: 17 });
export const Direct = stroke(<path d="M5 12h12M13 7l5 5-5 5" />, { size: 17 });

/* ---------- drawn by hand ---------- */

/** The theme toggle in the admin bar (not the site's ThemeIcon: it has no aria-hidden). */
export const ThemeIconAdmin = () => (
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" {...decorative}>
        <circle cx="12" cy="12" r="9" />
        <path d="M12 3a9 9 0 0 1 0 18z" fill="currentColor" />
    </svg>
);
export const Google = () => (
    <svg width="20" height="20" viewBox="0 0 48 48" {...decorative}>
        <path
            fill="#FFC107"
            d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"
        />
        <path fill="#FF3D00" d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z" />
        <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z" />
        <path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z" />
    </svg>
);
/** The sending ring that runs round a round button while it waits. */
export const Ring = () => (
    <svg className="ad-ring" {...decorative}>
        <rect pathLength={100} />
    </svg>
);
export const Dot = () => (
    <svg width="12" height="12" viewBox="0 0 24 24" {...decorative}>
        <circle cx="12" cy="12" r="4" fill="currentColor" />
    </svg>
);
export const DotSmall = () => (
    <svg width="12" height="12" viewBox="0 0 24 24" {...decorative}>
        <circle cx="12" cy="12" r="3" fill="currentColor" />
    </svg>
);

/* ---------- the navigation and the work facts ---------- */

export const NAV_ICONS: Record<string, JSX.Element> = {
    desk: <Desk />,
    works: <Book size={19} />,
    notes: <Sheet />,
    comments: <Bubble />,
    reviewers: <People />,
    stats: <Trend />,
    newsletter: <Mail size={19} />,
    site: <Globe size={19} width={1.8} />,
};

export const FACT_ICONS: Record<string, JSX.Element> = {
    lock: <Lock />,
    people: <People size={16} />,
    globe: <Globe size={16} width={1.8} />,
    draft: <Draft />,
    pen: <Pen size={16} width={1.8} />,
    done: <Done />,
    book: <Book />,
    clock: <Clock size={16} join />,
};
