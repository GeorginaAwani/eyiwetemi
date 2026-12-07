import { Head, Link, router, usePage } from '@inertiajs/react';
import { createPortal } from 'react-dom';
import { EditorState } from 'prosemirror-state';
import { EditorView } from 'prosemirror-view';
import { useCallback, useEffect, useRef, useState } from 'react';
import { Brand, ThemeMenu, ViewSite } from '../../Components/admin/AdminTop';
import { KSelect } from '../../Components/admin/Controls';
import {
    addFootnote,
    asPoem,
    bulletList,
    editorPlugins,
    insertImage,
    sceneBreak,
    setLink,
    toggleBold,
    toggleItalic,
    toggleQuote,
} from '../../Components/admin/editor/plugins';
import { ChapterRow } from '../../Components/admin/editor/chapters';
import {
    BarPanels,
    Panel,
    Flash,
    PublishControls,
    PublishState,
    VersionRow,
    VersionView,
} from '../../Components/admin/editor/publish';
import PlanPanel, { CardBody } from '../../Components/admin/editor/PlanPanel';
import { fromStored, toStored } from '../../Components/admin/editor/schema';
import { hitsInView, markNames, SweepName, termsOf, wordRx } from '../../Components/admin/editor/sweep';
import SweepPanel from '../../Components/admin/editor/SweepPanel';
import { CommentsPanel, locate, MarkCard, marksPlugin, Note, NoteReply, setMarks } from '../../Components/admin/editor/marks';
import type { Plan } from '../../Components/admin/plan/types';
import {
    Footnote,
    List,
    Quote,
    Break,
    BackSmall,
    Close,
    LinkIcon,
    Picture,
    Full,
    Chevron,
} from '../../Components/admin/Icons';
import { heading } from '../../lib/headings';
import { json, xsrf } from '../../lib/http';
import { prefersReducedMotion } from '../../lib/motion';
import { localDraft, noConnection, sendWaitingDrafts, useOnline, writingItem } from '../../lib/offline';
import { plural, pluralWord } from '../../lib/text';
import { Work, Soundtrack, Quote as QuoteType, Item, Draft, Other, SaveState } from '../../Components/admin/editor/types';
import { PHONE, wordsIn } from '../../Components/admin/editor/shared';
import { SaveNote } from '../../Components/admin/editor/SaveNote';
import { EditableTitle } from '../../Components/admin/editor/EditableTitle';
import { QuoteBlock } from '../../Components/admin/editor/QuoteBlock';
import { PartOpener } from '../../Components/admin/editor/PartOpener';
import { SoundtrackField } from '../../Components/admin/editor/SoundtrackField';
import { PlusMenu } from '../../Components/admin/editor/PlusMenu';
import { SelectionBar } from '../../Components/admin/editor/SelectionBar';
import { NewPov } from '../../Components/admin/editor/NewPov';
import { TwoDrafts, TwoDraftsText } from '../../Components/admin/editor/TwoDrafts';

type Props = {
    work: Work;
    item: Item;
    draft: Draft;
    characters: { id: number; name: string }[];
    images: Record<number, string>;
    publish: PublishState;
    chapters: ChapterRow[];
    plan: Plan | null;
    sweep: { names: SweepName[]; mark: boolean };
    notes: Note[];
};

/** The reader's marks between scenes, as the prototype names them. */
const BREAK_LOOK: Record<string, string> = { line_dot: 'dot', asterisks: 'ast', asterism: 'asterism', short_line: 'rule', space: 'space' };
const fmt = (n: number) => n.toLocaleString('en-GB');

/**
 * The writing screen: the page as the reader will see it (the chapter's number in the novel's style, its title,
 * POV, soundtrack and heading quote), saving as she types. A selection bar formats on a computer, a button row
 * above the keyboard on a phone; Full screen hides everything but the page.
 */
export default function Write({ work, item: fromServer, draft, characters: chars0, images, publish, chapters, plan: plan0, sweep, notes: notes0 }: Props) {
    /* changes this device kept while the server couldn't have them come back first */
    const [waiting] = useState(() => localDraft.get(fromServer.id));
    const [item] = useState<Item>(() => (waiting ? { ...fromServer, ...(waiting.fields as Partial<Item>), ...(waiting.body ? { body: waiting.body } : {}) } : fromServer));
    const online = useOnline();
    const onlineRef = useRef(online);
    onlineRef.current = online;
    const [clash, setClash] = useState<{ other: Other; revision: number; at: number } | null>(null);
    const [pick, setPick] = useState(0);
    const clashRef = useRef(false);
    clashRef.current = !!clash;
    const part = item.type === 'part';
    const kind = work.kind;
    const [save, setSave] = useState<SaveState>(() => (navigator.onLine ? 'saved' : 'off'));
    const [words, setWords] = useState(0);
    const [focus, setFocus] = useState(false);
    const [toast, setToast] = useState('');
    const [pub, setPub] = useState<PublishState>(publish);
    const [flashed, setFlashed] = useState<Flash>(null);
    const [open, setOpen] = useState<{ version: VersionRow; body: Record<string, unknown> } | null>(null);
    const [pov, setPov] = useState<number | null>(item.pov);
    const [plan, setPlan] = useState<Plan | null>(plan0);
    const [names, setNames] = useState<SweepName[]>(sweep.names);
    const [mark, setMark] = useState(sweep.mark);
    const [panel, setPanel] = useState<Panel>('');
    const [sweepNames, setSweepNames] = useState(false);
    const [addingName, setAddingName] = useState(false);
    const [card, setCard] = useState<{ id: number; rect: DOMRect } | null>(null);
    /* reviewers' open notes: marked in the text, one card open under its paragraph */
    const [notes, setNotes] = useState<Note[]>(notes0);
    const [openNote, setOpenNote] = useState<number | null>(null);
    const [hideMarks, setHideMarks] = useState(() => localStorage.getItem('eyiAdmHideMarks') === '1');
    const noteHost = useRef<HTMLDivElement | null>(null);
    if (!noteHost.current && typeof document !== 'undefined') {
        noteHost.current = document.createElement('div');
        noteHost.current.className = 'w-rc';
        noteHost.current.contentEditable = 'false';
    }
    const toggleNote = useRef<(id: number) => void>(() => undefined);
    const me = usePage().props.auth.user;
    const characters = plan ? plan.chars.map((c) => ({ id: c.id, name: c.name })) : chars0;
    const [quote, setQuote] = useState<QuoteType>(item.quote);
    const [tick, setTick] = useState(0);
    const view = useRef<EditorView | null>(null);
    const mount = useRef<HTMLDivElement>(null);
    const page = useRef<HTMLDivElement>(null);
    const titleEl = useRef<HTMLHeadingElement>(null);

    /* ---------- saving: changes gather for a moment, then one request; a failed save tries again ---------- */
    const pending = useRef<Record<string, unknown>>(waiting ? { ...waiting.fields } : {});
    const bodyDirty = useRef(!!waiting?.body);
    /* the server's draft these changes grew from: a different one there means it was changed on another device */
    const base = useRef(waiting ? waiting.base : draft.revision);
    /* everything not yet confirmed by the server, kept on this device too */
    const unsent = useRef<{ fields: Record<string, unknown>; body: boolean }>({ fields: waiting ? { ...waiting.fields } : {}, body: !!waiting?.body });
    const keepTimer = useRef(0);
    /* when this device's draft last changed (Two drafts shows it) */
    const editedAt = useRef(waiting ? waiting.at : Date.now());
    const timer = useRef(0);
    const flying = useRef(false);
    const url = `/works/${work.slug}/write/${item.id}`;

    const take = useCallback(() => {
        const body: Record<string, unknown> = { ...pending.current };
        if (bodyDirty.current && view.current) {
            body.body = toStored(view.current.state.doc);
        }
        pending.current = {};
        bodyDirty.current = false;

        return body;
    }, []);

    /** Write what the server hasn't confirmed to this device, so nothing is lost if the page goes or the line drops. */
    const keepHere = useCallback(() => {
        window.clearTimeout(keepTimer.current);
        const u = unsent.current;
        if (!u.body && !Object.keys(u.fields).length) {
            localDraft.drop(fromServer.id);

            return;
        }
        localDraft.put(fromServer.id, { url, fields: u.fields, body: u.body && view.current ? toStored(view.current.state.doc) : undefined, base: base.current, at: editedAt.current });
    }, [fromServer.id, url]);

    /** Resolves false when the server didn't take it (no connection, or two drafts to choose between). */
    const flush = useCallback(async (): Promise<boolean> => {
        window.clearTimeout(timer.current);
        if (flying.current) {
            timer.current = window.setTimeout(flush, 300);

            return true;
        }
        if (!onlineRef.current) {
            keepHere();
            setSave('off');

            return false;
        }
        const body = take();
        if (!Object.keys(body).length) {
            setSave('saved');

            return true;
        }
        flying.current = true;
        const { status, data } = await json<{ soundtrack: Soundtrack; revision: number; other: Other }>('PATCH', url, { ...body, base: base.current });
        flying.current = false;
        if (status !== 200) {
            pending.current = { ...body, ...pending.current };
            if ('body' in body) {
                delete pending.current.body;
                bodyDirty.current = true;
            }
            keepHere();
            if (status === 409 && data.other) {
                setClash({ other: data.other, revision: data.revision ?? 0, at: editedAt.current });
                setPick(0);
                setPanel('clash');
                setSave('saved');
            } else if (status === 0) {
                noConnection();
                setSave('off');
            } else {
                setSave('bad');
                timer.current = window.setTimeout(flush, 4000);
            }

            return false;
        }
        if (typeof data.revision === 'number') {
            base.current = data.revision ?? base.current;
        }
        if (Object.keys(pending.current).length || bodyDirty.current) {
            keepHere();
            timer.current = window.setTimeout(flush, 300);
        } else {
            unsent.current = { fields: {}, body: false };
            localDraft.drop(fromServer.id);
            window.setTimeout(() => !flying.current && !bodyDirty.current && !Object.keys(pending.current).length && setSave(onlineRef.current ? 'saved' : 'off'), prefersReducedMotion() ? 100 : 450);
        }

        return true;
    }, [take, url, keepHere, fromServer.id]);

    const queue = useCallback(
        (patch: Record<string, unknown> | null, delay = 600) => {
            if (patch) {
                Object.assign(pending.current, patch);
                Object.assign(unsent.current.fields, patch);
            }
            if (bodyDirty.current) {
                unsent.current.body = true;
            }
            editedAt.current = Date.now();
            window.clearTimeout(keepTimer.current);
            keepTimer.current = window.setTimeout(keepHere, 400);
            window.clearTimeout(timer.current);
            if (!onlineRef.current || clashRef.current) {
                setSave(onlineRef.current ? 'saved' : 'off');

                return;
            }
            setSave('saving');
            timer.current = window.setTimeout(flush, delay);
        },
        [flush],
    );

    /** Save everything waiting, now (before publishing or restoring). */
    const saveNow = useCallback(async () => {
        while (flying.current) {
            await new Promise((r) => window.setTimeout(r, 80));
        }

        return flush();
    }, [flush]);

    /* this page sends its own draft; back online, what waited here goes (Saving… → Saved) */
    useEffect(() => {
        writingItem(fromServer.id);

        return () => writingItem(null);
    }, [fromServer.id]);
    useEffect(() => {
        if (!online) {
            setSave('off');

            return;
        }
        if (bodyDirty.current || Object.keys(pending.current).length) {
            setSave('saving');
            window.clearTimeout(timer.current);
            timer.current = window.setTimeout(flush, prefersReducedMotion() ? 0 : 400);
        } else {
            setSave((s) => (s === 'off' ? 'saved' : s));
        }
    }, [online]);

    const flashTimer = useRef(0);
    const flash = (f: Flash) => {
        setFlashed(f);
        window.clearTimeout(flashTimer.current);
        flashTimer.current = window.setTimeout(() => setFlashed(null), 1800);
    };

    /* two drafts: the one not kept goes into Versions */
    const twoShown = !!clash && panel === 'clash';
    async function keepOne() {
        if (!clash || !view.current) {
            return;
        }
        const mine = toStored(view.current.state.doc);
        const { status, data } = await json<{ revision: number; body: Record<string, unknown>; publish: PublishState; other: Other }>('POST', `${url}/two-drafts`, {
            keep: pick === 0 ? 'this' : 'other',
            body: mine,
            revision: clash.revision,
        });
        if (status === 409 && data.other) {
            setClash({ other: data.other, revision: data.revision ?? clash.revision, at: clash.at });

            return;
        }
        if (status !== 200 || !data.body) {
            say(status === 0 ? 'No connection. Try again.' : 'That didn’t work. Try again.');

            return;
        }
        base.current = data.revision ?? base.current;
        bodyDirty.current = false;
        delete pending.current.body;
        unsent.current.body = false;
        if (pick === 1) {
            let doc = fromStored(data.body as never, images);
            if (kind === 'poem') {
                doc = asPoem(doc);
            }
            const v = view.current;
            v.updateState(EditorState.create({ doc, plugins: v.state.plugins }));
            setWords(wordsIn(v));
        }
        if (data.publish) {
            setPub(data.publish);
        }
        setClash(null);
        setPanel('');
        keepHere();
        say('Kept. The other is in Versions.');
        if (Object.keys(pending.current).length) {
            queue(null, 0);
        }
    }

    /* a version opens in place of the page */
    async function openVersion(v: VersionRow) {
        await saveNow();
        const { status, data } = await json<{ body: Record<string, unknown> }>('GET', `${url}/versions/${v.id}`);
        if (status === 200 && data.body) {
            setOpen({ version: v, body: data.body });
            window.scrollTo({ top: 0, behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
        }
    }

    async function restore() {
        if (!open) {
            return;
        }
        await saveNow();
        const { status, data } = await json<PublishState & { body: Record<string, unknown> }>('POST', `${url}/versions/${open.version.id}/restore`);
        if (status !== 200 || !data.body || !view.current) {
            say('That didn’t restore. Try again.');

            return;
        }
        let doc = fromStored(data.body as never, images);
        if (kind === 'poem') {
            doc = asPoem(doc);
        }
        const v = view.current;
        v.updateState(EditorState.create({ doc, plugins: v.state.plugins }));
        setWords(wordsIn(v));
        setPub(data as PublishState);
        setOpen(null);
        say('Restored as your draft');
    }

    /* leaving the page saves what's left, even as the page goes */
    useEffect(() => {
        const leave = () => {
            keepHere();
            if (!onlineRef.current || clashRef.current) {
                return;
            }
            const body = take();
            if (Object.keys(body).length) {
                body.base = base.current;
                window.setTimeout(() => sendWaitingDrafts(), 4000);
                fetch(url, {
                    method: 'PATCH',
                    keepalive: true,
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': xsrf() },
                    body: JSON.stringify(body),
                }).catch(() => undefined);
            }
        };
        window.addEventListener('pagehide', leave);
        const off = router.on('before', leave);

        return () => {
            window.removeEventListener('pagehide', leave);
            off();
            leave();
        };
    }, [take, url, keepHere]);

    /* ---------- the page's look: its own body class, the scene-break mark, settling in ---------- */
    useEffect(() => {
        const b = document.body.classList;
        b.add('wa', 'wpage');
        const look = BREAK_LOOK[work.sceneBreak] ?? 'dot';
        if (look !== 'dot') {
            document.documentElement.dataset.sb = look;
        }
        const el = page.current;
        if (el) {
            [...el.children].forEach((c, i) => (c as HTMLElement).style.setProperty('--k', String(i)));
            el.classList.add('settle');
        }

        return () => {
            b.remove('wa', 'wpage');
            delete document.documentElement.dataset.sb;
            document.documentElement.classList.remove('focus', 'typing');
        };
    }, [work.sceneBreak]);

    /* ---------- the editor ---------- */
    const [linking, setLinking] = useState(false);
    const linkingRef = useRef(false);
    linkingRef.current = linking;

    useEffect(() => {
        if (part || !mount.current) {
            return;
        }
        let doc = fromStored(item.body as never, images);
        if (kind === 'poem') {
            doc = asPoem(doc);
        }
        const v = new EditorView(
            { mount: mount.current },
            {
                state: EditorState.create({
                    doc,
                    plugins: [
                        ...editorPlugins(kind, {
                            link: () => {
                                if (view.current && !view.current.state.selection.empty) {
                                    setLinking(true);
                                }

                                return true;
                            },
                        }),
                        marksPlugin(
                            notes0,
                            () => noteHost.current!,
                            (id) => toggleNote.current(id),
                        ),
                    ],
                }),
                attributes: {
                    id: 'ed',
                    role: 'textbox',
                    'aria-multiline': 'true',
                    'aria-label': work.multi ? label() : work.title,
                    spellcheck: 'true',
                },
                dispatchTransaction(tr) {
                    const next = v.state.apply(tr);
                    v.updateState(next);
                    if (tr.docChanged) {
                        /* a published chapter with edits waiting: Update */
                        setPub((p) => (p.state === 'pub' ? { ...p, state: 'chg' } : p));
                        bodyDirty.current = true;
                        queue(null);
                        setWords(wordsIn(v));
                    }
                    setTick((t) => t + 1);
                },
                handleDOMEvents: {
                    focus: () => {
                        typing(true);
                        setTick((t) => t + 1);

                        return false;
                    },
                    blur: () => {
                        window.setTimeout(() => {
                            if (!v.dom.contains(document.activeElement) && !linkingRef.current) {
                                typing(false);
                            }
                            setTick((t) => t + 1);
                        }, 120);

                        return false;
                    },
                },
            },
        );
        view.current = v;
        setWords(wordsIn(v));
        if (work.multi && !item.title && !v.state.doc.textContent.trim()) {
            window.setTimeout(() => titleEl.current?.focus(), prefersReducedMotion() ? 0 : 400);
        }

        return () => {
            v.destroy();
            view.current = null;
        };
    }, []);

    function label(): string {
        if (part) {
            return work.showPartNumbers ? heading(item.number, work.partWord, work.partStyle) : '';
        }
        if (work.collection) {
            return `${({ poem: 'Poem', essay: 'Essay' } as Record<string, string>)[kind] ?? 'Story'} ${item.number}`;
        }

        return heading(item.number, 'Chapter', work.headingStyle);
    }

    function run(cmd: (s: EditorState, d?: EditorView['dispatch'], v?: EditorView) => boolean) {
        const v = view.current;
        if (v) {
            cmd(v.state, v.dispatch, v);
            v.focus();
        }
    }

    /* phone: the button row rides on the keyboard; the header and bar step away while she types */
    const kbrow = useRef<HTMLDivElement>(null);
    function typing(on: boolean) {
        document.documentElement.classList.toggle('typing', on && PHONE());
        kbrow.current?.classList.toggle('on', on && PHONE());
    }
    /* the row follows the editor's focus (a tap that places the caret counts too) */
    useEffect(() => {
        const ed = view.current;
        if (ed && !linkingRef.current) {
            typing(ed.hasFocus());
        }
    });
    useEffect(() => {
        const bump = () => setTick((t) => t + 1);
        document.addEventListener('selectionchange', bump);

        return () => document.removeEventListener('selectionchange', bump);
    }, []);

    useEffect(() => {
        const vv = window.visualViewport;
        if (!vv) {
            return;
        }
        const place = () => {
            if (kbrow.current) {
                kbrow.current.style.transform = `translateY(${-(window.innerHeight - vv.height - vv.offsetTop)}px)`;
            }
        };
        vv.addEventListener('resize', place);
        vv.addEventListener('scroll', place);

        return () => {
            vv.removeEventListener('resize', place);
            vv.removeEventListener('scroll', place);
        };
    }, []);

    /* ---------- pictures (essays and stories) ---------- */
    const file = useRef<HTMLInputElement>(null);
    async function upload(f: File) {
        const body = new FormData();
        body.append('image', f);
        setSave('saving');
        try {
            const res = await fetch(`${url}/image`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': xsrf() },
                body,
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                say(data.errors?.image?.[0] ?? 'That picture couldn’t be added. Try again.');
                setSave('saved');

                return;
            }
            run(insertImage(data.mediaId, data.src));
        } catch {
            say('No connection. Try again.');
            setSave('bad');
        }
    }

    const toastTimer = useRef(0);
    function say(t: string) {
        setToast(t);
        window.clearTimeout(toastTimer.current);
        toastTimer.current = window.setTimeout(() => setToast(''), 2600);
    }

    /* ---------- full screen ---------- */
    useEffect(() => {
        document.documentElement.classList.toggle('focus', focus);
        if (!focus) {
            return;
        }
        view.current?.focus();
        const esc = (e: KeyboardEvent) => {
            if (e.key === 'Escape' && !document.querySelector('.k-select.open') && !linkingRef.current) {
                setFocus(false);
                window.setTimeout(() => document.getElementById('foB')?.focus(), 0);
            }
        };
        document.addEventListener('keydown', esc);

        return () => document.removeEventListener('keydown', esc);
    }, [focus]);

    const kick = work.multi ? label() : '';
    const privateTitle = kind === 'novel' && !part && !work.showChapterTitles;
    const v = view.current;
    void tick;
    const unswept = v && !part ? hitsInView(v, item.id, termsOf(names, [])).length : 0;

    /* plain names faintly marked while writing */
    useEffect(() => markNames(view.current, names, mark));

    /* a reviewer's card opens under its paragraph (and counts as seen), and folds away again */
    const closeNote = async () => {
        noteHost.current?.classList.remove('open');
        await new Promise((r) => window.setTimeout(r, prefersReducedMotion() ? 0 : 300));
        setOpenNote(null);
    };
    toggleNote.current = (id: number) => {
        if (openNote === id) {
            void closeNote();

            return;
        }
        setOpenNote(id);
        const n = notes.find((x) => x.id === id);
        if (n?.new) {
            setNotes((ns) => ns.map((x) => (x.id === id ? { ...x, new: false } : x)));
            json('POST', '/comments/seen', { ids: [id] });
        }
    };
    useEffect(() => {
        setMarks(view.current, { open: openNote });
        if (openNote === null) {
            return;
        }
        const f = requestAnimationFrame(() => requestAnimationFrame(() => noteHost.current?.classList.add('open')));

        return () => cancelAnimationFrame(f);
    }, [openNote]);
    useEffect(() => {
        setMarks(view.current, { notes });
    }, [notes]);
    useEffect(() => {
        setMarks(view.current, { hide: hideMarks });
    }, [hideMarks]);

    async function noteReply(n: Note, text: string): Promise<boolean> {
        const { status, data } = await json<{ reply: NoteReply }>('POST', `/comments/${n.id}/reply`, { body: text });
        if (status !== 201 || !data.reply) {
            return false;
        }
        setNotes((ns) => ns.map((x) => (x.id === n.id ? { ...x, replies: [...x.replies, data.reply!] } : x)));

        return true;
    }

    /* Accept puts the suggestion in the draft here (it saves like any edit); the note is then done */
    async function noteDone(n: Note, to: 'accepted' | 'rejected' | 'resolved') {
        const v = view.current;
        if (to === 'accepted' && v) {
            const at = locate(v.state.doc, n);
            if (!at) {
                return;
            }
            v.dispatch(n.ins ? v.state.tr.insertText(n.ins, at.from, at.to) : v.state.tr.delete(at.from, at.to));
        }
        const { status } = await json('PATCH', `/comments/${n.id}/status`, { status: to, apply: false });
        if (status !== 200) {
            return;
        }
        await closeNote();
        setNotes((ns) => ns.filter((x) => x.id !== n.id));
    }

    /* tap a marked name: their card */
    useEffect(() => {
        const ed = view.current?.dom;
        if (!ed || !plan) {
            return;
        }
        const click = (e: MouseEvent) => {
            if (!mark || getSelection()?.toString()) {
                return;
            }
            const doc = document as Document & {
                caretRangeFromPoint?: (x: number, y: number) => Range | null;
                caretPositionFromPoint?: (x: number, y: number) => { offsetNode: Node; offset: number } | null;
            };
            let node: Node | null = null;
            let off = 0;
            if (doc.caretPositionFromPoint) {
                const c = doc.caretPositionFromPoint(e.clientX, e.clientY);
                node = c?.offsetNode ?? null;
                off = c?.offset ?? 0;
            } else if (doc.caretRangeFromPoint) {
                const r = doc.caretRangeFromPoint(e.clientX, e.clientY);
                node = r?.startContainer ?? null;
                off = r?.startOffset ?? 0;
            }
            if (!node || node.nodeType !== 3) {
                setCard(null);

                return;
            }
            const t = (node as Text).data;
            for (const c of plan.chars) {
                for (const n of [c.name, c.typedAs, ...c.aliases].filter(Boolean)) {
                    for (const m of t.matchAll(wordRx(n))) {
                        if (off >= m.index! && off <= m.index! + m[0].length) {
                            const r = document.createRange();
                            r.setStart(node, m.index!);
                            r.setEnd(node, m.index! + m[0].length);
                            setCard({ id: c.id, rect: r.getBoundingClientRect() });

                            return;
                        }
                    }
                }
            }
            setCard(null);
        };
        ed.addEventListener('click', click);

        return () => ed.removeEventListener('click', click);
    }, [plan, mark, tick]);

    return (
        <>
            <Head title={`${item.title || work.title}`} />
            <main className="ad-page" id="main">
                <header className="wa-top" id="wTop">
                    <Brand />
                    <Link className="wa-crumb" id="crumb" href={work.href}>
                        <BackSmall />
                        <span>{work.title}</span>
                    </Link>
                    <span className="wa-sp" />
                    <SaveNote state={save} flash={flashed} id="sv" />
                    <ViewSite />
                    <button className="ad-ic fo" id="foB" type="button" aria-label="Full screen" aria-pressed={focus} onClick={() => setFocus(true)}>
                        <Full />
                    </button>
                    <ThemeMenu />
                    <PublishControls
                        url={url}
                        part={part}
                        words={words}
                        pub={pub}
                        setPub={setPub}
                        flush={saveNow}
                        online={online}
                        flash={flash}
                        unswept={unswept}
                        openSweep={() => setPanel('sweep')}
                        nameHref={work.untitled ? `/works/${work.slug}?tab=settings` : undefined}
                        say={say}
                        label={work.multi ? `${work.collection ? (({ poem: 'poem', essay: 'essay' } as Record<string, string>)[kind] ?? 'story') : 'chapter'} ${item.number}` : work.title}
                    />
                </header>
                <div className="wa-body">
                    <div className={`w-page k-${part ? 'part' : kind}${open || twoShown ? ' vmode' : ''}`} id="pg" ref={page}>
                        {part ? (
                            <PartOpener work={work} item={item} kick={kick} quote={quote} setQuote={setQuote} queue={queue} titleEl={titleEl} />
                        ) : (
                            <>
                                <div className="wc-open">
                                    {kick && <span className="w-hn">{kick}</span>}
                                    {work.multi ? (
                                        privateTitle ? (
                                            <div className="wc-pt">
                                                <span className="k-fl" id="tiL">
                                                    Private title
                                                </span>
                                                <EditableTitle
                                                    el={titleEl}
                                                    initial={item.title}
                                                    placeholder="Only you see this"
                                                    className="w-tt w-ce w-pvt"
                                                    labelledBy="tiL"
                                                    onText={(t) => queue({ title: t })}
                                                    onEnter={() => view.current?.focus()}
                                                />
                                            </div>
                                        ) : (
                                            <EditableTitle
                                                el={titleEl}
                                                initial={item.title}
                                                placeholder="Title"
                                                className="w-tt w-ce"
                                                onText={(t) => queue({ title: t })}
                                                onEnter={() => view.current?.focus()}
                                            />
                                        )
                                    ) : (
                                        <h1 className="w-tt" id="ti">
                                            {work.title}
                                        </h1>
                                    )}
                                    {kind === 'novel' && (
                                        <KSelect
                                            className="wc-povs"
                                            id="povB"
                                            buttonClassName="k-sbtn wc-povb"
                                            listClassName="w-lb2"
                                            label="POV"
                                            value={pov ? String(pov) : ''}
                                            options={[
                                                ...characters.map((c) => ({ value: String(c.id), label: c.name })),
                                                { value: '', label: 'No POV' },
                                                ...(plan ? [{ value: '__add', label: 'Add a name', add: true }] : []),
                                            ]}
                                            display={<span className={`v${pov ? '' : ' w-phx'}`}>{characters.find((c) => c.id === pov)?.name ?? 'POV'}</span>}
                                            onPick={(val) => {
                                                if (val === '__add') {
                                                    setAddingName(true);

                                                    return;
                                                }
                                                const id = val ? Number(val) : null;
                                                setPov(id);
                                                queue({ pov: id }, 0);
                                            }}
                                        />
                                    )}
                                    {kind === 'novel' && plan && (
                                        <NewPov
                                            show={addingName}
                                            onCancel={() => setAddingName(false)}
                                            onCreate={async (name) => {
                                                const { data } = await json<{ plan: Plan }>('POST', `/works/${work.slug}/plan/characters`, { name });
                                                const made = data.plan?.chars.find((c) => c.name === name) ?? data.plan?.chars[data.plan.chars.length - 1];
                                                if (data.plan && made) {
                                                    setPlan(data.plan);
                                                    setPov(made.id);
                                                    queue({ pov: made.id }, 0);
                                                }
                                                setAddingName(false);
                                            }}
                                        />
                                    )}
                                    <SoundtrackField initial={item.soundtrack} url={url} setSave={setSave} />
                                    {!quote && (
                                        <button className="wc-qb" type="button" id="qB" onClick={() => setQuote({ q: '', by: '' })}>
                                            <Quote size={15} />
                                            <span>Quote</span>
                                        </button>
                                    )}
                                </div>
                                {quote && (
                                    <QuoteBlock quote={quote} onChange={(q) => queue({ quote: q })} onRemove={() => (setQuote(null), queue({ quote: null }, 0))} onDone={() => view.current?.focus()} />
                                )}
                                <div ref={mount} hidden={!!open || twoShown} />
                                {twoShown && clash && <TwoDraftsText key={pick} mine={view.current ? toStored(view.current.state.doc) : null} other={clash.other.body} pick={pick} />}
                                {open && (
                                    <VersionView
                                        version={open.version}
                                        body={open.body as never}
                                        current={view.current ? toStored(view.current.state.doc) : null}
                                        onBack={() => setOpen(null)}
                                        onRestore={restore}
                                    />
                                )}
                                <PlusMenu view={v} kind={kind} onImage={() => file.current?.click()} run={run} />
                            </>
                        )}
                    </div>
                </div>
            </main>
            <BarPanels
                work={work}
                itemId={item.id}
                part={part}
                words={words}
                rows={chapters}
                pub={pub}
                current={() => (view.current ? toStored(view.current.state.doc) : null)}
                onOpenVersion={openVersion}
                panel={panel}
                clashNode={clash ? <TwoDrafts mine={{ words, at: clash.at }} other={clash.other} pick={pick} setPick={setPick} onKeep={keepOne} /> : null}
                setPanel={(p) => {
                    setSweepNames(false);
                    setPanel(p);
                }}
                planNode={plan ? <PlanPanel plan={plan} setPlan={setPlan} slug={work.slug} itemId={item.id} isPart={part} text={v ? v.state.doc.textContent : ''} pov={pov} /> : null}
                sweepNode={
                    part ? null : (
                        <SweepPanel
                            view={v}
                            slug={work.slug}
                            itemId={item.id}
                            multi={work.multi}
                            novel={kind === 'novel'}
                            unit={work.collection ? (({ poem: 'poem', essay: 'essay' } as Record<string, string>)[kind] ?? 'story') : 'chapter'}
                            names={names}
                            setNames={setNames}
                            mark={mark}
                            setMark={(on) => {
                                setMark(on);
                                json('PATCH', `/works/${work.slug}/sweep/mark`, { on });
                            }}
                            say={say}
                            startOnNames={sweepNames}
                            kick={(id) => {
                                const r = chapters.find((c) => c.id === id);

                                return r ? (work.collection ? `${r.number}` : heading(r.number, 'Chapter', work.headingStyle)) : '';
                            }}
                        />
                    )
                }
                sweepCount={unswept}
                commentsNode={
                    !part ? (
                        <CommentsPanel
                            notes={notes}
                            unit={kind === 'novel' ? 'chapter' : work.multi ? 'piece' : kind}
                            slug={work.slug}
                            hide={hideMarks}
                            setHide={setHideMarks}
                            onOpen={(n) => {
                                setPanel('');
                                if (n.block) {
                                    view.current?.dom.querySelector(`[data-c="${n.id}"]`)?.scrollIntoView({ block: 'center', behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
                                    if (openNote !== n.id) {
                                        toggleNote.current(n.id);
                                    }
                                }
                            }}
                        />
                    ) : null
                }
                commentsCount={notes.length}
                countLabel={
                    part ? 'Part page · 2 pages' : `${fmt(words)} ${pluralWord(words, 'word')}${words ? ` · ≈ ${plural(Math.ceil(words / 280), 'page')}` : ''}`
                }
            />
            {openNote !== null &&
                noteHost.current &&
                notes.some((n) => n.id === openNote) &&
                createPortal(
                    <MarkCard
                        note={notes.find((n) => n.id === openNote)!}
                        me={{ name: me?.name ?? '', photo: null }}
                        onClose={() => void closeNote()}
                        onReply={(t) =>
                            noteReply(
                                notes.find((n) => n.id === openNote)!,
                                t,
                            )
                        }
                        onDone={(to) =>
                            noteDone(
                                notes.find((n) => n.id === openNote)!,
                                to,
                            )
                        }
                    />,
                    noteHost.current,
                )}
            {!part && <SelectionBar view={v} kind={kind} linking={linking} setLinking={setLinking} run={run} />}
            {!part && (
                <div className="w-kbrow" id="kbrow" role="toolbar" aria-label="Format" ref={kbrow} onMouseDown={(e) => e.preventDefault()}>
                    <button type="button" aria-label="Bold" onClick={() => run(toggleBold)}>
                        <b className="w-g">B</b>
                    </button>
                    <button type="button" aria-label="Italic" onClick={() => run(toggleItalic)}>
                        <i className="w-g it">I</i>
                    </button>
                    <button type="button" aria-label="Quote" onClick={() => run(toggleQuote(kind))}>
                        <Quote />
                    </button>
                    <button type="button" aria-label="Footnote" onClick={() => run(addFootnote)}>
                        <Footnote />
                    </button>
                    {kind === 'essay' && (
                        <>
                            <button type="button" aria-label="List" onClick={() => run(bulletList())}>
                                <List />
                            </button>
                            <button type="button" aria-label="Image" onClick={() => file.current?.click()}>
                                <Picture />
                            </button>
                        </>
                    )}
                    {(kind === 'novel' || kind === 'story') && (
                        <button type="button" aria-label="Scene break" onClick={() => run(sceneBreak(false))}>
                            <Break />
                        </button>
                    )}
                    <button
                        type="button"
                        aria-label="Link"
                        onClick={() => {
                            const u = view.current && !view.current.state.selection.empty ? window.prompt('Link') : null;
                            if (u) {
                                run(setLink(u.trim()));
                            }
                        }}
                    >
                        <LinkIcon />
                    </button>
                    <span className="sp" />
                    <button
                        type="button"
                        className="dn"
                        aria-label="Hide keyboard"
                        onClick={() => {
                            view.current?.dom.blur();
                            getSelection()?.removeAllRanges();
                        }}
                    >
                        <Chevron size={20} />
                    </button>
                </div>
            )}
            <div className="w-fx" id="fx">
                <SaveNote state={save} flash={flashed} id="sv2" />
                <button className="ad-ic" id="fxB" type="button" aria-label="Leave full screen" onClick={() => setFocus(false)}>
                    <Full />
                </button>
            </div>
            {card && plan && plan.chars.find((c) => c.id === card.id) && (
                <div
                    className="pl-card fl"
                    role="dialog"
                    aria-label={plan.chars.find((c) => c.id === card.id)!.name}
                    style={{
                        width: Math.min(320, window.innerWidth - 32),
                        left: Math.max(16, Math.min(card.rect.left + window.scrollX - 30, window.innerWidth - Math.min(320, window.innerWidth - 32) - 16)),
                        top: card.rect.bottom + window.scrollY + 10,
                    }}
                >
                    <div className="hd">
                        <b>{plan.chars.find((c) => c.id === card.id)!.name}</b>
                        <button className="ad-ic" type="button" aria-label="Close" onClick={() => setCard(null)}>
                            <Close size={16} />
                        </button>
                    </div>
                    <CardBody c={plan.chars.find((c) => c.id === card.id)!} plan={plan} slug={work.slug} full={false} />
                </div>
            )}
            <div className={`w-toast${toast ? ' on' : ''}`} id="toast" role="status" aria-live="polite">
                {toast}
            </div>
            <input type="file" ref={file} accept="image/jpeg,image/png,image/webp" hidden onChange={(e) => (e.target.files?.[0] && upload(e.target.files[0]), (e.target.value = ''))} />
        </>
    );
}
