import { SaveState } from '../Controls';
import { CoverData } from '../../../types/works';
import { KKind } from '../NewWork';
import { CollectionChoice, SeriesChoice } from '../../../types/admin';
import { Person as Invited } from '../People';

export type Tab = 'chapters' | 'plan' | 'settings';

export type Reviewer = { kind: 'user' | 'invite'; id: number; name: string; seed: string; state: 'on' | 'invited' | 'expired' };

export type Person = Pick<Invited, 'id' | 'name' | 'email' | 'seed'>;

export type Settings = {
    slug: string;
    /** what to show: her title, or the Untitled #n label */
    title: string;
    /** the title she typed; '' while the work is untitled */
    name: string;
    untitled: boolean;
    kind: KKind;
    collectionKind: string;
    description: string;
    cover: CoverData;
    hasCover: boolean;
    genres: string[];
    status: string;
    visibility: 'private' | 'reviewers' | 'public';
    seriesId: number | null;
    seriesPosition: number;
    collectionId: number | null;
    headingStyle: string;
    showChapterTitles: boolean;
    showPov: boolean;
    partWord: string;
    partStyle: string;
    showPartNumbers: boolean;
    sceneBreak: string;
    contentNotes: string;
    published: { live: number; drafts: number; ever: boolean };
    writeHref: string;
    inPrint: { coming: boolean; href: string } | null;
};

export type Choices = { series: SeriesChoice[]; collections: CollectionChoice[]; genres: string[]; reviewers: Reviewer[]; people: Person[] };

export type Saved = { slug: string; href: string; title: string; name: string; untitled: boolean; collectionId: number | null; seriesId: number | null; seriesPosition: number | null; collections: CollectionChoice[]; reviewers: Reviewer[] };

export type FormProps = {
    w: Settings;
    set: (changes: Partial<Settings>, body?: Record<string, unknown>) => void;
    later: (key: string, ms: number, body: Record<string, unknown>) => void;
    patch: (body: Record<string, unknown>) => Promise<Saved | null>;
    title: string;
    titleError: string;
    typedTitle: (v: string) => void;
    series: SeriesChoice[];
    setSeries: (s: SeriesChoice[]) => void;
    collections: CollectionChoice[];
    reviewers: Reviewer[];
    setReviewers: (r: Reviewer[]) => void;
    choices: Choices;
    slug: { current: string };
    setSave: (s: SaveState) => void;
};
