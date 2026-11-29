import "../../../../css/admin/notes.css";
import "../../../../css/admin/newsletter.css";
import "../../../../css/admin/site.css";
import { ReactNode, useEffect, useRef, useState } from 'react';
import { EditorState } from 'prosemirror-state';
import { EditorView } from 'prosemirror-view';
import { Ring } from '../Icons';
import { isEmptyDoc, Json, noteDoc, notePlugins } from './editor';
import { atFmt, dShort, inA } from './lines';
import { json } from '../../../lib/http';
import { plural } from '../../../lib/text';
import { I } from './icons';
import { NoteRow, Pop } from './types';

const KEEP = 'eyiAdmNoteDraft:';

/* ------------------------------------------------------------------ one note, open */
type NoteCardProps = {
    note: NoteRow;
    fresh: boolean;
    followers: number;
    wlab: ReactNode;
    popFor: Pop['kind'] | null;
    viewRef: React.MutableRefObject<EditorView | null>;
    flushRef: React.MutableRefObject<() => Promise<void>>;
    onSaved: (n: NoteRow) => void;
    onAct: (a: string, btn: HTMLElement) => void;
    onFocus: (on: boolean) => void;
    onLink: () => boolean;
};

export function NoteCard({
    note,
    fresh,
    followers,
    wlab,
    popFor,
    viewRef,
    flushRef,
    onSaved,
    onAct,
    onFocus,
    onLink,
}: NoteCardProps) {
    const host = useRef<HTMLDivElement>(null);
    const box = useRef<HTMLDivElement>(null);
    const [save, setSave] = useState<'saved' | 'saving' | 'device'>(() => (localStorage.getItem(KEEP + note.id) ? 'device' : 'saved'));
    const [typing, setTyping] = useState(false);
    const [empty, setEmpty] = useState(() => !note.text.trim());
    const [error, setError] = useState('');
    const timer = useRef(0);
    const pending = useRef<Json | null>(null);
    const noteRef = useRef(note);
    noteRef.current = note;

    async function send(): Promise<void> {
        window.clearTimeout(timer.current);
        const body = pending.current;
        if (!body) {
            return;
        }
        pending.current = null;
        const { status: st, data } = await json<{ note: NoteRow }>('PATCH', `/notes/${noteRef.current.id}`, { body });
        if (st === 200 && data.note) {
            localStorage.removeItem(KEEP + noteRef.current.id);
            onSaved(data.note);
            setSave('saved');
            setTyping(false);
        } else {
            /* no connection: the words wait on this device and go when it's back */
            localStorage.setItem(KEEP + noteRef.current.id, JSON.stringify(body));
            setSave('device');
        }
        const sv = box.current?.querySelector('.nt-sv');
        inA(sv ?? null);
    }

    useEffect(() => {
        const kept = localStorage.getItem(KEEP + note.id);
        let doc = noteDoc(note.body);
        if (kept) {
            try {
                doc = noteDoc(JSON.parse(kept));
                pending.current = JSON.parse(kept);
            } catch {
                localStorage.removeItem(KEEP + note.id);
            }
        }
        const v = new EditorView(host.current!, {
            state: EditorState.create({ doc, plugins: notePlugins(onLink) }),
            attributes: (state) => ({
                class: `nt-eb${isEmptyDoc(state.doc) ? ' ph' : ''}`,
                role: 'textbox',
                'aria-multiline': 'true',
                'aria-label': 'Note',
                'data-ph': 'Start writing',
            }),
            dispatchTransaction(tr) {
                const s = v.state.apply(tr);
                v.updateState(s);
                if (tr.docChanged) {
                    setEmpty(isEmptyDoc(s.doc));
                    setTyping(true);
                    setSave('saving');
                    pending.current = s.doc.toJSON() as Json;
                    window.clearTimeout(timer.current);
                    timer.current = window.setTimeout(() => void send(), 600);
                }
            },
            handleDOMEvents: {
                focus: () => {
                    onFocus(true);

                    return false;
                },
                blur: () => {
                    window.setTimeout(() => {
                        if (!box.current?.contains(document.activeElement) && !document.querySelector('.nt-kb')?.contains(document.activeElement)) {
                            onFocus(false);
                        }
                    }, 120);

                    return false;
                },
            },
        });
        viewRef.current = v;
        flushRef.current = send;
        const online = () => pending.current && void send();
        window.addEventListener('online', online);
        const err = (e: Event) => setError((e as CustomEvent<string>).detail);
        window.addEventListener('admin:note-error', err);

        return () => {
            void send();
            window.removeEventListener('online', online);
            window.removeEventListener('admin:note-error', err);
            if (viewRef.current === v) {
                viewRef.current = null;
            }
            v.destroy();
        };
    }, []);

    const live = note.state === 'live';
    const sch = note.state === 'sch';
    const dirty = live && (note.changed || typing);
    const label = fresh ? 'New note' : sch ? 'Scheduled' : live ? (dirty ? 'Edits not out' : `${note.day ? dShort(note.day) : ''} · Published`) : 'Draft';
    const icon = sch ? I.clock15 : live && !dirty ? I.globe15 : I.pen15;
    const go = live ? 'Update' : sch ? 'Publish now' : 'Publish';
    const act = (a: string) => (e: React.MouseEvent<HTMLElement>) => onAct(a, e.currentTarget);

    return (
        <div className="nl-o" data-id={note.id} role="group" aria-label="Note" ref={box}>
            <div className="nl-oh">
                <span className={`nt-st${sch ? ' sch' : ''}`}>
                    {icon}
                    <span>{label}</span>
                </span>
                <span className={`nt-sv${save === 'saving' ? ' ing' : ''}`} aria-live="polite">
                    {error ? (
                        <>
                            {I.alert15}
                            <span>{error}</span>
                        </>
                    ) : save === 'saving' ? (
                        <>
                            {I.dot}
                            <span>Saving</span>
                        </>
                    ) : save === 'device' ? (
                        <>
                            {I.cloud15}
                            <span>On this device</span>
                        </>
                    ) : (
                        <>
                            {I.tick15}
                            <span>Saved</span>
                        </>
                    )}
                </span>
                <button className="ad-ic nt-x" type="button" aria-label="Close" onClick={act('close')}>
                    {I.x18}
                </button>
            </div>
            <div className="nt-bw" ref={host} />
            <div className="nt-phw">
                {note.photo && (
                    <div className="nt-ph">
                        <img src={note.photo.src} alt="" />
                        <div className="nt-pha">
                            <button className="w-act" type="button" onClick={act('photo')}>
                                Replace
                            </button>
                            <button className="w-act" type="button" onClick={act('rmph')}>
                                Remove
                            </button>
                        </div>
                    </div>
                )}
            </div>
            <div className="nl-ob">
                <div className="l">
                    <div className="nt-awr">
                        <button className="k-sbtn nt-aw" type="button" aria-haspopup="listbox" aria-expanded={popFor === 'aw'} onClick={act('aw')}>
                            {I.book17}
                            <span className={`v${note.work ? '' : ' ph'}`}>{note.work ? wlab : 'About a work'}</span>
                            {I.chev16}
                        </button>
                    </div>
                    <button className="w-act" type="button" onClick={act('photo')}>
                        {I.img18}
                        <span>Photo</span>
                    </button>
                    <button
                        className={`w-act nt-tell${note.quiet ? ' off' : ''}`}
                        type="button"
                        aria-pressed={!note.quiet}
                        hidden={!followers}
                        title={note.quiet ? 'Quiet: followers won’t hear about it' : 'Followers hear about it'}
                        onClick={act('tell')}
                    >
                        <span className="ic">{note.quiet ? I.belloff18 : I.bell18}</span>
                        <span>{plural(followers, 'follower')}</span>
                    </button>
                </div>
                <div className="r">
                    <button className="w-act nt-del" type="button" aria-expanded={popFor === 'del'} onClick={act('del')}>
                        {I.trash17}
                        <span>Delete</span>
                    </button>
                    {!live && (
                        <button className={`w-act nt-sch${sch ? ' on' : ''}`} type="button" aria-haspopup="dialog" aria-expanded={popFor === 'sch'} onClick={act('sch')}>
                            {I.clock17}
                            <span>{sch && note.at ? atFmt(note.at) : 'Schedule'}</span>
                        </button>
                    )}
                    <button className={`k-btn sm nt-pub${popFor && popFor !== 'off' ? ' line' : ''}`} type="button" disabled={(empty && !note.photo) || (live && !dirty)} onClick={act('go')}>
                        <span>{go}</span>
                        <Ring />
                    </button>
                </div>
            </div>
        </div>
    );
}
