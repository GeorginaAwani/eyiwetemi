import "../../../../css/admin/newsletter.css";
import "../../../../css/admin/site.css";
import { useEffect, useRef, useState } from 'react';
import { KSelect } from '../Controls';
import { bye, inA, turn } from '../notes/lines';
import { json } from '../../../lib/http';
import type { SiteCtx } from '../../../Pages/Admin/Site';
import { dragSort, Field, flipFrom, I, moved, SavedMark, SaveMark } from './kit';
import { SocialIcon } from '../../site/Icons';

export type ContactData = {
    email: string;
    line: string;
    links: { network: string; handle: string }[];
};

const isWeb = (n: string) => n === 'Website' || n === 'Substack';

/** Contact: her email and footer line, and her links elsewhere (drag to order), as the footer shows them. */
export default function ContactTab({ s, contact, networks, setContact }: { s: SiteCtx; contact: ContactData; networks: string[]; setContact: (c: ContactData) => void }) {
    const [email, setEmail] = useState(contact.email);
    const [bad, setBad] = useState(false);
    const [saved, setSaved] = useState<SaveMark>('idle');
    const [gen, setGen] = useState(0);
    const [foot, setFoot] = useState(contact);
    const t = useRef(0);
    const ft = useRef(0);
    const box = useRef<HTMLDivElement>(null);
    const latest = useRef(contact);
    latest.current = contact;

    function save(c: ContactData) {
        setContact(c);
        window.clearTimeout(t.current);
        t.current = window.setTimeout(async () => {
            const { status } = await json('PATCH', '/site/contact', latest.current as unknown as Record<string, unknown>);
            setSaved(status === 200 ? 'saved' : status === 0 ? 'device' : 'bad');
        }, 400);
        window.clearTimeout(ft.current);
        ft.current = window.setTimeout(() => setFoot(latest.current), 350);
    }
    useEffect(() => () => window.clearTimeout(t.current), []);
    const setLinks = (links: ContactData['links'], structural = false) => {
        save({ ...latest.current, links });
        if (structural) {
            setGen((g) => g + 1);
        }
    };
    function move(i: number, to: number, keys: boolean) {
        const L = contact.links;
        to = Math.max(0, Math.min(L.length - 1, to));
        if (to === i) {
            return;
        }
        const order = L.map((_, j) => j);
        const [m] = order.splice(i, 1);
        order.splice(to, 0, m);
        const play = keys ? flipFrom(box.current, 'i') : null;
        setLinks(moved(L, i, to), true);
        s.after(() => {
            play?.((nk) => String(order[Number(nk)]));
            if (keys) {
                box.current?.querySelector<HTMLElement>(`[data-i="${to}"] [data-grip]`)?.focus();
            }
        });
    }

    return (
        <>
            <section className="nw-m sp-m">
                <h2>Write to me</h2>
                <div className="sp-cg2">
                    <Field
                        id="spEm"
                        label="Email"
                        type="email"
                        value={email}
                        placeholder="hello@…"
                        bad={bad}
                        onChange={(v) => {
                            setEmail(v);
                            const ok = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim());
                            setBad(!ok);
                            if (ok) {
                                save({ ...latest.current, email: v.trim() });
                            }
                        }}
                    />
                    <Field id="spLn" label="Line in the footer" value={contact.line} placeholder="One line" onChange={(v) => save({ ...latest.current, line: v })} />
                </div>
                <SavedMark state={saved} cls="sp-csv" />
                <p className="k-err sp-cerr" id="spEmE" hidden={!bad}>
                    That doesn’t look like an email address.
                </p>
            </section>
            <section className="nw-m sp-m">
                <h2>Elsewhere</h2>
                <div className="sp-lrs" id="spLrs" ref={box}>
                    {contact.links.map((l, i) => (
                        <div className="sp-rw sp-lr" data-i={i} data-drag="" key={`${gen}-${i}`}>
                            <button
                                className="sp-grip"
                                type="button"
                                aria-label={`Move ${l.network}. Use the up and down arrows`}
                                data-grip
                                onKeyDown={(e) => {
                                    if (/^Arrow(Up|Down)$/.test(e.key)) {
                                        e.preventDefault();
                                        move(i, i + (e.key === 'ArrowUp' ? -1 : 1), true);
                                    }
                                }}
                                onPointerDown={(e) => {
                                    if (e.button) {
                                        return;
                                    }
                                    e.preventDefault();
                                    const r = (e.target as Element).closest<HTMLElement>('.sp-lr')!;
                                    dragSort(
                                        e,
                                        r,
                                        () => [...box.current!.querySelectorAll<HTMLElement>(':scope>.sp-lr')],
                                        (from, to) => from !== to && move(from, to, false),
                                    );
                                }}
                            >
                                {I.grip15}
                            </button>
                            <span className="sp-li"><SocialIcon network={l.network} /></span>
                            <KSelect
                                className="sp-ks sp-lsel"
                                buttonClassName="k-sbtn sp-sel sm"
                                label="Site"
                                value={l.network}
                                options={networks.map((n) => ({
                                    value: n,
                                    label: n,
                                }))}
                                onPick={(v) => {
                                    const li = box.current?.querySelector(`[data-i="${i}"] .sp-li`) ?? null;
                                    turn(li, () => setLinks(contact.links.map((x, j) => (j === i ? { ...x, network: v } : x))));
                                }}
                            />
                            <span className="k-in sp-in sm">
                                <input
                                    defaultValue={l.handle}
                                    placeholder={isWeb(l.network) ? 'yoursite.com' : '@handle'}
                                    aria-label={`${l.network} address`}
                                    onChange={(e) => {
                                        const v = e.target.value.trim().replace(/^@/, '');
                                        setLinks(latest.current.links.map((x, j) => (j === i ? { ...x, handle: v } : x)));
                                    }}
                                />
                            </span>
                            <button
                                className="ad-ic"
                                type="button"
                                aria-label={`Remove ${l.network}`}
                                onClick={(e) => {
                                    const r = e.currentTarget.closest<HTMLElement>('.sp-lr');
                                    const go = () =>
                                        setLinks(
                                            latest.current.links.filter((_, j) => j !== i),
                                            true,
                                        );
                                    if (r) {
                                        bye(r, go);
                                    } else {
                                        go();
                                    }
                                }}
                            >
                                {I.x15}
                            </button>
                        </div>
                    ))}
                </div>
                <div className="sp-addrow">
                    <button
                        className="w-act sp-add"
                        type="button"
                        onClick={() => {
                            const used = contact.links.map((l) => l.network);
                            const n = networks.find((x) => !used.includes(x)) ?? 'Website';
                            setLinks([...contact.links, { network: n, handle: '' }], true);
                            s.after(() => {
                                const r = box.current?.lastElementChild ?? null;
                                inA(r);
                                r?.querySelector<HTMLInputElement>('input')?.focus();
                            });
                        }}
                    >
                        {I.plus16}
                        <span>Add a link</span>
                    </button>
                </div>
                <div className="sp-fpv">
                    <span className="k-fl">In the footer</span>
                    <div id="spFpv">
                        <div className="sp-ft">
                            <div>
                                <span className="h">Write to me</span>
                                <span className="e">{foot.email}</span>
                                <span className="sp-fic">
                                    {foot.links
                                        .filter((l) => l.handle)
                                        .map((l, i) => (
                                            <span className="ic nw-tip" tabIndex={0} data-tip={l.network} key={i}>
                                                <SocialIcon network={l.network} />
                                            </span>
                                        ))}
                                </span>
                            </div>
                            <div className="r">
                                <span className="wm">
                                    <span className="r">ey</span>
                                    <span className="r i first">ı</span>wetem
                                    <span className="i">ı</span>
                                </span>
                                <span className="m">
                                    {foot.line} © {new Date().getFullYear()}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </>
    );
}
