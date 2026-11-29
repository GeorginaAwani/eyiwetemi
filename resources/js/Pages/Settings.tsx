import "../../css/site/pages/settings.css";
import { Link, router } from '@inertiajs/react';
import { FormEvent, MouseEvent, useCallback, useEffect, useRef, useState } from 'react';
import SiteLayout from '@/Layouts/SiteLayout';
import { fieldErrors, json } from '@/lib/http';
import { forgetReading } from '@/Components/site/Offline';
import { Theme, prefersReducedMotion, setThemeFrom, THEMES } from '@/lib/motion';
import { G } from '@/Components/site/settings/icons';
import { Help, bad } from '@/Components/site/settings/help';
import { EditField, EditRow, useSaved, Saved } from '@/Components/site/settings/EditRow';
import { Photo } from '@/Components/site/settings/Photo';
import { DeleteCard } from '@/Components/site/settings/DeleteCard';
import { useTheme } from '@/Components/site/settings/useTheme';
import { NOTIFY, SEGS } from '@/Components/site/settings/options';

type Account = {
    name: string;
    username: string;
    email: string;
    seed: string;
    google: boolean;
    hasPassword: boolean;
    pendingEmail: string | null;
    lockedUntil: string | null;
    comments: number;
};
type Reading = { size: number; font: 'serif' | 'sans'; width: 'narrow' | 'wide'; lines: 'close' | 'airy'; theme: Theme };
type Props = { account: Account; notifications: Record<string, boolean>; reading: Reading; status: string | null };

const later = (days = 30) => new Date(Date.now() + days * 864e5).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });

/** Settings: your account, notifications, how chapters read, and deleting the account. */
export default function Settings({ account, notifications, reading, status }: Props) {
    const [me, setMe] = useState(account);
    const [editing, setEditing] = useState<string | null>(null);
    const [sending, setSending] = useState<string | null>(null);
    const [help, setHelpState] = useState<Record<string, Help>>({});
    const [f, setF] = useState({ name: '', user: '', email: '', pw: '', cur: '', new: '' });
    const [notif, setNotif] = useState(notifications);
    const [read, setRead] = useState(reading);
    const [del, setDel] = useState(false);
    const closeDel = useCallback(() => setDel(false), []);
    const [userCheck, setUserCheck] = useState<'idle' | 'check' | 'ok'>('idle');
    const [toc, setToc] = useState(0);
    const [again, setAgain] = useState<string | null>(null);
    const theme = useTheme();
    const checkSeq = useRef(0);
    const checkTimer = useRef<number>();
    const [nameSaved, flashName] = useSaved();
    const [userSaved, flashUser] = useSaved();
    const [pwSaved, flashPw] = useSaved();

    const setHelp = (k: string, h: Help) => setHelpState((all) => ({ ...all, [k]: h }));
    const set = (k: keyof typeof f, v: string) => setF((all) => ({ ...all, [k]: v }));

    const base: Record<string, Help> = {
        name: { node: 'Shown with your comments.' },
        pw: {
            node: (
                <>
                    So we know it’s you.{' '}
                    <a className="pf-sug pf-fg" onClick={() => forgot('pw')}>
                        Forgot it?
                    </a>
                </>
            ),
        },
        new: { node: 'At least 8 characters.' },
    };

    const open = (k: string) => {
        setEditing(k);
        setF({ name: k === 'name' ? me.name : '', user: k === 'user' ? me.username : '', email: '', pw: '', cur: '', new: '' });
        setHelpState({});
        setUserCheck('idle');
    };
    const close = () => setEditing(null);

    /* the reading defaults this device uses, so the Reader opens the way you set it */
    useEffect(() => {
        try {
            const local = JSON.parse(localStorage.getItem('eyiRead') || '{}');
            const { theme: _t, ...rest } = read;
            localStorage.setItem('eyiRead', JSON.stringify({ ...local, ...rest }));
        } catch {
            /* private mode */
        }
    }, [read]);

    /* contents: follows where you are */
    useEffect(() => {
        const ids = ['account', 'notifications', 'reading'];
        const spy = () => {
            let k = 0;
            ids.forEach((id, i) => {
                const el = document.getElementById(id);
                if (el && el.getBoundingClientRect().top < innerHeight * 0.35) {
                    k = i;
                }
            });
            if (innerHeight + scrollY >= document.documentElement.scrollHeight - 4) {
                k = ids.length - 1;
            }
            setToc(k);
        };
        spy();
        addEventListener('scroll', spy, { passive: true });

        return () => removeEventListener('scroll', spy);
    }, []);

    const failed = (status: number) => bad(status === 429 ? 'Too many tries. Wait a minute.' : 'Something went wrong. Try again.');

    /* ---- name ---- */
    const saveName = async (e: FormEvent) => {
        e.preventDefault();
        const v = f.name.trim();
        if (!v) {
            return setHelp('name', bad('Type your name.'));
        }
        if (v === me.name) {
            return close();
        }
        setSending('name');
        const { status, data } = await json<{ name: string }>('PATCH', '/settings/name', { name: v });
        setSending(null);
        if (status !== 200) {
            return setHelp('name', fieldErrors(data).name ? bad(fieldErrors(data).name) : failed(status));
        }
        setMe((m) => ({ ...m, name: data.name ?? v }));
        close();
        flashName();
        router.reload({ only: ['auth'] });
    };

    /* ---- username: checked as you type ---- */
    const checkUser = useCallback(
        (v: string) => {
            window.clearTimeout(checkTimer.current);
            const id = ++checkSeq.current;
            const u = v.trim().toLowerCase();
            if (!u) {
                setUserCheck('idle');
                return setHelp('user', null);
            }
            if (u === me.username) {
                setUserCheck('idle');
                return setHelp('user', { node: 'That’s your username now.' });
            }
            setUserCheck('check');
            setHelp('user', { node: 'Checking…' });
            checkTimer.current = window.setTimeout(async () => {
                const { status, data } = await json<{ ok: boolean; message: string; suggestions: string[] }>('GET', `/username-check?${new URLSearchParams({ u, name: me.name })}`);
                if (id !== checkSeq.current) {
                    return;
                }
                if (status !== 200) {
                    setUserCheck('idle');
                    return setHelp('user', failed(status));
                }
                if (data.ok) {
                    setUserCheck('ok');
                    return setHelp('user', {
                        node: (
                            <>
                                <span className="pf-okt">@{u} is free.</span> Your next change can be on {later()}. @{me.username} stays held for you for 30 days, and old @mentions follow you.
                            </>
                        ),
                    });
                }
                setUserCheck('idle');
                setHelp(
                    'user',
                    bad(
                        <>
                            {data.message}
                            {(data.suggestions ?? []).length > 0 && ' Try '}
                            {(data.suggestions ?? []).map((s) => (
                                <a
                                    key={s}
                                    className="pf-sug"
                                    onClick={() => {
                                        set('user', s);
                                        checkUser(s);
                                    }}
                                >
                                    @{s}{' '}
                                </a>
                            ))}
                        </>,
                    ),
                );
            }, 480);
        },
        [me.username, me.name],
    );
    const saveUser = async (e: FormEvent) => {
        e.preventDefault();
        if (userCheck !== 'ok') {
            return;
        }
        setSending('user');
        const { status, data } = await json<{ username: string; nextChange: string }>('PATCH', '/settings/username', { username: f.user });
        setSending(null);
        if (status !== 200) {
            setUserCheck('idle');
            return setHelp('user', fieldErrors(data).username ? bad(fieldErrors(data).username) : failed(status));
        }
        setMe((m) => ({ ...m, username: data.username ?? m.username, lockedUntil: data.nextChange ?? later() }));
        close();
        flashUser();
        router.reload({ only: ['auth'] });
    };

    /* ---- email: a link to the new address; nothing changes until it's opened ---- */
    const saveEmail = async (e: FormEvent) => {
        e.preventDefault();
        const v = f.email.trim();
        if (!/^\S+@\S+\.\S+$/.test(v)) {
            return setHelp('email', bad(v ? 'That doesn’t look like an email.' : 'Type your new email.'));
        }
        if (v.toLowerCase() === me.email.toLowerCase()) {
            return setHelp('email', bad('That’s your email now.'));
        }
        setHelp('email', null);
        if (!f.pw) {
            return setHelp('pw', bad('Type your password.'));
        }
        setSending('email');
        const { status, data } = await json<{ pending: string }>('POST', '/settings/email', { email: v, password: f.pw });
        setSending(null);
        if (status !== 200) {
            const errors = fieldErrors(data);
            setHelp('email', errors.email ? bad(errors.email) : null);
            return setHelp('pw', errors.password ? bad(errors.password) : errors.email ? base.pw : failed(status));
        }
        setMe((m) => ({ ...m, pendingEmail: data.pending ?? v }));
        close();
    };
    const sendAgain = async () => {
        const { status } = await json('POST', '/settings/email/again');
        setAgain(status === 200 ? 'Sent again' : 'Wait a minute');
        window.setTimeout(() => setAgain(null), 2400);
    };
    const cancelEmail = async () => {
        const { status } = await json('DELETE', '/settings/email/pending');
        if (status === 200) {
            setMe((m) => ({ ...m, pendingEmail: null }));
        }
    };

    /* ---- password ---- */
    const savePw = async (e: FormEvent) => {
        e.preventDefault();
        if (me.hasPassword && !f.cur) {
            return setHelp('cur', bad('Type your current password.'));
        }
        if (f.new.length < 8) {
            return setHelp('new', bad('At least 8 characters.'));
        }
        setSending('pw');
        const { status, data } = await json('PUT', '/settings/password', me.hasPassword ? { current_password: f.cur, password: f.new } : { password: f.new });
        setSending(null);
        if (status !== 200) {
            const errors = fieldErrors(data);
            setHelp('cur', errors.current_password ? bad(errors.current_password) : null);
            return setHelp('new', errors.password ? bad(errors.password) : errors.current_password ? base.new : failed(status));
        }
        setMe((m) => ({ ...m, hasPassword: true }));
        close();
        flashPw();
    };
    async function forgot(field: string) {
        const { status } = await json('POST', '/forgot-password', { email: me.email });
        setHelp(
            field,
            status === 200
                ? {
                      node: (
                          <>
                              We sent a reset link to <b>{me.email}</b>.
                          </>
                      ),
                  }
                : failed(status),
        );
    }

    /* ---- photo, notifications, reading ---- */
    const shuffle = async () => {
        const { status, data } = await json<{ seed: string }>('POST', '/settings/photo');
        if (status === 200 && data.seed) {
            setMe((m) => ({ ...m, seed: data.seed as string }));
            router.reload({ only: ['auth'] });
        }
    };
    const toggle = async (key: string) => {
        const on = !notif[key];
        setNotif((n) => ({ ...n, [key]: on }));
        const { status } = await json('PUT', '/settings/notifications', { key, on });
        if (status !== 200) {
            setNotif((n) => ({ ...n, [key]: !on }));
        }
    };
    const pick = (k: keyof Reading, value: string | number) => {
        setRead((r) => ({ ...r, [k]: value }));
        json('PUT', '/settings/reading', { [k]: value });
    };

    const pwAction = me.hasPassword ? 'Change' : 'Add';
    const goTo = (id: string) => (e: MouseEvent) => {
        e.preventDefault();
        document.getElementById(id)?.scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
        history.replaceState(null, '', `#${id}`);
    };

    return (
        <SiteLayout title="Settings">
            <div className="wrap pf3s">
                <Link className="pf-back" href="/profile">
                    ‹ Profile
                </Link>
                <h1 className="pf3-h1">Settings</h1>
                <div className="pf3-sg">
                    <nav className="pf-tocs" aria-label="Settings">
                        {[
                            ['account', 'Account'],
                            ['notifications', 'Notifications'],
                            ['reading', 'Reading'],
                        ].map(([id, label], i) => (
                            <a key={id} className={`pf-toc${toc === i ? ' on' : ''}`} href={`#${id}`} onClick={goTo(id)} aria-current={toc === i ? 'true' : undefined}>
                                {label}
                            </a>
                        ))}
                    </nav>
                    <div className="pf-col">
                        <section className="pf-set" id="account">
                            <h2 className="pf-h2">Account</h2>
                            <div className="pf-srow pf-photo">
                                <span className="pf-sl">Profile photo</span>
                                <Photo seed={me.seed} onShuffle={shuffle} />
                                <span />
                            </div>

                            <EditRow
                                k="name"
                                label="Name"
                                open={editing === 'name'}
                                onOpen={() => open('name')}
                                onClose={close}
                                action="Edit"
                                sending={sending === 'name' ? 'sending' : 'idle'}
                                onSubmit={saveName}
                                view={
                                    <div className="pf-vin">
                                        <span className="pf-val">{me.name}</span>
                                        <Saved on={nameSaved} />
                                    </div>
                                }
                                form={
                                    <EditField
                                        name="name"
                                        value={f.name}
                                        onChange={(v) => {
                                            set('name', v);
                                            setHelp('name', null);
                                        }}
                                        help={help.name ?? base.name}
                                    />
                                }
                            />

                            <EditRow
                                k="user"
                                label="Username"
                                open={editing === 'user'}
                                onOpen={() => open('user')}
                                onClose={close}
                                action="Edit"
                                locked={me.lockedUntil !== null}
                                sending={sending === 'user' ? 'sending' : 'idle'}
                                onSubmit={saveUser}
                                view={
                                    <div className="pf-vin">
                                        <span className="pf-val">@{me.username}</span>
                                        {me.lockedUntil && <small className="pf-lock">Next change from {me.lockedUntil}</small>}
                                        <Saved on={userSaved} />
                                    </div>
                                }
                                form={
                                    <EditField
                                        name="user"
                                        at
                                        status={userCheck}
                                        value={f.user}
                                        onChange={(v) => {
                                            set('user', v);
                                            checkUser(v);
                                        }}
                                        help={help.user ?? null}
                                    />
                                }
                            />

                            {me.google ? (
                                <div className="pf-srow pf-gonly">
                                    <span className="pf-sl">Signed in with</span>
                                    <span className="pf-sv pf-gv">
                                        {G}Google · {me.email}
                                    </span>
                                    <span />
                                </div>
                            ) : (
                                <EditRow
                                    k="email"
                                    label="Email"
                                    open={editing === 'email'}
                                    onOpen={() => open('email')}
                                    onClose={close}
                                    action="Change"
                                    saveLabel="Send link"
                                    sending={sending === 'email' ? 'sending' : 'idle'}
                                    onSubmit={saveEmail}
                                    view={
                                        <div className="pf-vin">
                                            <span className="pf-val">{me.email}</span>
                                            <span className={`pf-wait${me.pendingEmail || status ? ' show' : ''}`} aria-live="polite">
                                                {me.pendingEmail ? (
                                                    <>
                                                        Check <b>{me.pendingEmail}</b> for a link. Your email changes when you open it.{' '}
                                                        <a className="pf-sug" onClick={sendAgain}>
                                                            {again ?? 'Send again'}
                                                        </a>{' '}
                                                        <a className="pf-sug" onClick={cancelEmail}>
                                                            Cancel change
                                                        </a>
                                                    </>
                                                ) : (
                                                    status
                                                )}
                                            </span>
                                        </div>
                                    }
                                    form={
                                        <>
                                            <EditField
                                                name="email"
                                                label="New email"
                                                type="email"
                                                placeholder="you@example.com"
                                                value={f.email}
                                                onChange={(v) => {
                                                    set('email', v);
                                                    setHelp('email', null);
                                                }}
                                                help={help.email ?? null}
                                            />
                                            <EditField
                                                name="pw"
                                                label="Your password"
                                                type="password"
                                                value={f.pw}
                                                onChange={(v) => {
                                                    set('pw', v);
                                                    setHelp('pw', null);
                                                }}
                                                help={help.pw ?? base.pw}
                                            />
                                        </>
                                    }
                                />
                            )}

                            <EditRow
                                k="pw"
                                label="Password"
                                open={editing === 'pw'}
                                onOpen={() => open('pw')}
                                onClose={close}
                                action={pwAction}
                                sending={sending === 'pw' ? 'sending' : 'idle'}
                                onSubmit={savePw}
                                view={
                                    <div className="pf-vin">
                                        {me.hasPassword ? (
                                            <span className="pf-val pf-dots">••••••••••</span>
                                        ) : (
                                            <span className="pf-val" style={{ color: 'var(--muted)' }}>
                                                None yet
                                            </span>
                                        )}
                                        <Saved on={pwSaved} />
                                    </div>
                                }
                                form={
                                    <>
                                        {me.hasPassword && (
                                            <EditField
                                                name="cur"
                                                label="Current password"
                                                type="password"
                                                value={f.cur}
                                                onChange={(v) => {
                                                    set('cur', v);
                                                    setHelp('cur', null);
                                                }}
                                                help={help.cur ?? null}
                                            />
                                        )}
                                        <EditField
                                            name="new"
                                            label="New password"
                                            type="password"
                                            value={f.new}
                                            onChange={(v) => {
                                                set('new', v);
                                                setHelp('new', null);
                                            }}
                                            help={help.new ?? base.new}
                                        />
                                    </>
                                }
                                extra={
                                    me.hasPassword && (
                                        <a className="pf-sug pf-forgot pf-fg" onClick={() => forgot('new')}>
                                            Forgot it?
                                        </a>
                                    )
                                }
                            />
                        </section>

                        <section className="pf-set" id="notifications">
                            <h2 className="pf-h2">Notifications</h2>
                            <div className="pf-nh">
                                <span />
                                <span>On the site</span>
                                <span>By email</span>
                            </div>
                            {NOTIFY.map((n) => (
                                <div className="pf-nrow" key={n.key}>
                                    <span>{n.label}</span>
                                    {(['site', 'email'] as const).map((where) => {
                                        const key = `${n.key}.${where}`;

                                        return (
                                            <button
                                                key={key}
                                                type="button"
                                                className={`pf-tg${notif[key] ? ' on' : ''}`}
                                                role="switch"
                                                aria-checked={notif[key]}
                                                aria-label={`${n.label}: ${where === 'site' ? 'on the site' : 'by email'}`}
                                                onClick={() => toggle(key)}
                                            >
                                                <i />
                                            </button>
                                        );
                                    })}
                                </div>
                            ))}
                        </section>

                        <section className="pf-set" id="reading">
                            <h2 className="pf-h2">Reading</h2>
                            <div className="pf-srow pf-tall">
                                <span className="pf-sl">Theme</span>
                                <span className="pf-sv pf-sws">
                                    {THEMES.map((t) => (
                                        <button
                                            key={t.key}
                                            type="button"
                                            className={`pf-sw${theme === t.key ? ' on' : ''}`}
                                            style={{ background: t.bg, color: t.ink }}
                                            aria-pressed={theme === t.key}
                                            onClick={(e) => {
                                                setThemeFrom(t.key, e.currentTarget);
                                                pick('theme', t.key);
                                            }}
                                        >
                                            {t.name}
                                        </button>
                                    ))}
                                </span>
                                <span />
                            </div>
                            {SEGS.map((seg) => (
                                <div className="pf-srow" key={seg.k}>
                                    <span className="pf-sl">{seg.label}</span>
                                    <span className="pf-sv">
                                        <span className="pf-seg" role="group" aria-label={seg.label}>
                                            {seg.options.map(([value, label]) => (
                                                <button
                                                    key={value}
                                                    type="button"
                                                    className={read[seg.k] === value ? 'on' : undefined}
                                                    aria-pressed={read[seg.k] === value}
                                                    onClick={() => pick(seg.k, value)}
                                                >
                                                    {label}
                                                </button>
                                            ))}
                                        </span>
                                    </span>
                                    <span />
                                </div>
                            ))}
                        </section>

                        <section className="pf-set pf-del">
                            <div className="pf-srow">
                                <span className="pf-sl">Delete account</span>
                                <span className="pf-sv pf-mut">Your likes, follows and comments go with it.</span>
                                <button type="button" className="pf-danger" onClick={() => setDel(true)}>
                                    Delete account
                                </button>
                            </div>
                            <div className="pf-out">
                                <Link className="link" href="/logout" method="post" as="button" onClick={forgetReading}>
                                    Sign out
                                </Link>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
            <DeleteCard open={del} onClose={closeDel} username={me.username} comments={me.comments} />
        </SiteLayout>
    );
}
