import "../../../../css/admin/plan.css";
import "../../../../css/admin/newsletter.css";
import { useState } from 'react';
import { plainName } from '../../../lib/tone';
import { plural } from '../../../lib/text';
import { Unfold } from '../Controls';
import { Head, Act, NewName } from './shared';
import { Plan, Api, Go } from './types';

/* ---------------------------------------------------------------- world */
export function WorldView({ plan, api, go }: { plan: Plan; api: Api; go: Go }) {
    const [adding, setAdding] = useState(false);
    const [newGroup, setNewGroup] = useState(false);
    const [gName, setGName] = useState('');
    const [renaming, setRenaming] = useState<number | null>(null);
    const [rename, setRename] = useState('');
    const [deleting, setDeleting] = useState<number | null>(null);
    const n = plan.groups.reduce((a, g) => a + g.entries.length, 0);

    return (
        <>
            <Head meta={plural(n, 'entry', 'entries')}>
                <Act label="New entry" onClick={() => (setAdding(!adding), setNewGroup(false))} />
                <Act label="New group" onClick={() => (setNewGroup(!newGroup), setAdding(false), setGName(''))} />
            </Head>
            <NewName
                show={adding}
                placeholder="e.g. Ping2jiang1"
                groups={plan.groups}
                onCancel={() => setAdding(false)}
                onCreate={async (name, group) => {
                    const p = await api('POST', 'entries', { name, group });
                    setAdding(false);
                    const made = p?.groups.find((g) => g.id === group)?.entries.slice(-1)[0];
                    if (made) {
                        go('world', made.id);
                    }
                }}
            />
            <Unfold show={newGroup} id="plGU">
                <div className="pl-new">
                    <div className="k-f">
                        <label className="k-fl" htmlFor="plGI">
                            Group name
                        </label>
                        <span className="k-in">
                            <input id="plGI" autoComplete="off" placeholder="e.g. Food" value={gName} onChange={(e) => setGName(e.target.value)} />
                        </span>
                    </div>
                    <div className="pl-nb">
                        <button className="k-btn sm" type="button" onClick={async () => gName.trim() && (await api('POST', 'groups', { name: gName.trim() })) && setNewGroup(false)}>
                            <span>Create</span>
                        </button>
                        <button className="w-act" type="button" onClick={() => setNewGroup(false)}>
                            Cancel
                        </button>
                    </div>
                </div>
            </Unfold>
            {plan.groups.map((g) => {
                const next = plan.groups.find((x) => x.id !== g.id);

                return (
                    <div key={g.id}>
                        <div className="pl-grp g">
                            <h3>{g.name}</h3>
                            <span className="k-meta">{g.entries.length || ''}</span>
                            <span className="pl-ga">
                                <button className="w-act" type="button" onClick={() => (setRenaming(renaming === g.id ? null : g.id), setRename(g.name))}>
                                    Rename
                                </button>
                                {plan.groups.length > 1 && (
                                    <button className="w-act" type="button" onClick={() => setDeleting(deleting === g.id ? null : g.id)}>
                                        Delete
                                    </button>
                                )}
                            </span>
                        </div>
                        <Unfold show={renaming === g.id}>
                            <div className="pl-new sm">
                                <div className="k-f">
                                    <label className="k-fl" htmlFor={`plGRI-${g.id}`}>
                                        New name
                                    </label>
                                    <span className="k-in">
                                        <input id={`plGRI-${g.id}`} value={rename} autoComplete="off" onChange={(e) => setRename(e.target.value)} />
                                    </span>
                                </div>
                                <div className="pl-nb">
                                    <button className="k-btn sm" type="button" onClick={async () => rename.trim() && (await api('PATCH', `groups/${g.id}`, { name: rename.trim() })) && setRenaming(null)}>
                                        <span>Save</span>
                                    </button>
                                    <button className="w-act" type="button" onClick={() => setRenaming(null)}>
                                        Cancel
                                    </button>
                                </div>
                            </div>
                        </Unfold>
                        <Unfold show={deleting === g.id}>
                            <div className="pl-delc">
                                <p>
                                    Delete {g.name}?{g.entries.length && next ? ` ${g.entries.length === 1 ? 'Its entry moves' : 'Its entries move'} to ${next.name}.` : ''}
                                </p>
                                <div className="pl-nb">
                                    <button className="k-btn sm danger" type="button" onClick={async () => (await api('DELETE', `groups/${g.id}`, { move_to: next?.id ?? null })) && setDeleting(null)}>
                                        <span>Delete</span>
                                    </button>
                                    <button className="w-act" type="button" onClick={() => setDeleting(null)}>
                                        Cancel
                                    </button>
                                </div>
                            </div>
                        </Unfold>
                        {g.entries.length ? (
                            <div className="pl-rows">
                                {g.entries.map((e) => (
                                    <a
                                        key={e.id}
                                        href="#"
                                        className="pl-row w"
                                        onClick={(ev) => {
                                            ev.preventDefault();
                                            go('world', e.id);
                                        }}
                                    >
                                        <span className="nm">{e.name}</span>
                                        <span className="ty">{e.typedAs && plainName(e.name) !== e.typedAs ? e.typedAs : ''}</span>
                                        <span className="rl">{e.description}</span>
                                        <span className="k-fact pv" />
                                        <span className="k-fact in">{e.in.length} ch.</span>
                                    </a>
                                ))}
                            </div>
                        ) : (
                            <p className="pl-empty sm">Nothing here yet.</p>
                        )}
                    </div>
                );
            })}
        </>
    );
}
