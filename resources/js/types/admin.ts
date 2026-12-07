import { CoverData } from './works';

/** A draft being written now, as the admin shell's "writing now" list draws it. */
export type NowRow = { href: string; title: string; untitled?: boolean; meta: string };

/** A series a new work can be filed in. */
export type SeriesChoice = { id: number; name: string; books: number };

/** A collection a new work can go in. */
export type CollectionChoice = { id: number; title: string; slug: string; kind: string };

/** What the new-work form offers: the admin shell's `newWork` prop. */
export type NewWorkChoices = { series: SeriesChoice[]; collections: CollectionChoice[] };

/** A work as the admin's lists show it: its title, kind and cover. */
export type WorkSummary = { slug: string; title: string; kind: string; cover: CoverData };
