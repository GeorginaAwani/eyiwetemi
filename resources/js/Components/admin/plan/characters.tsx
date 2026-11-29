import "../../../../css/admin/plan.css";
import { useState } from 'react';
import { plainName } from '../../../lib/tone';
import { plural } from '../../../lib/text';
import { Pov } from '../Icons';
import { Head, Act, NewName } from './shared';
import { Plan, Api, Go } from './types';

/* ---------------------------------------------------------------- characters */
export function CharsView({ plan, api, go }: { plan: Plan; api: Api; go: Go }) {
    const [adding, setAdding] = useState(false);

    return (
        <>
            <Head meta={plural(plan.chars.length, 'character')}>
                <Act label="New character" onClick={() => setAdding(!adding)} />
            </Head>
            <NewName
                show={adding}
                placeholder="e.g. Xu2 Wei1"
                onCancel={() => setAdding(false)}
                onCreate={async (name) => {
                    const p = await api('POST', 'characters', { name });
                    const made = p?.chars[p.chars.length - 1];
                    setAdding(false);
                    if (made) {
                        go('ch', made.id);
                    }
                }}
            />
            {plan.chars.length ? (
                <div className="pl-rows" id="plRows">
                    {plan.chars.map((c) => (
                        <a
                            key={c.id}
                            href="#"
                            className="pl-row"
                            onClick={(e) => {
                                e.preventDefault();
                                go('ch', c.id);
                            }}
                        >
                            <span className="nm">{c.name}</span>
                            <span className="ty">{c.typedAs && c.typedAs !== c.name && plainName(c.name) !== c.typedAs ? c.typedAs : ''}</span>
                            <span className="rl">{c.role}</span>
                            <span className="k-fact pv">
                                {c.pov.length ? (
                                    <>
                                        <Pov />
                                        {c.pov.length}
                                    </>
                                ) : null}
                            </span>
                            <span className="k-fact in">{new Set([...c.pov, ...c.in]).size} ch.</span>
                        </a>
                    ))}
                </div>
            ) : (
                <p className="pl-empty">No characters yet.</p>
            )}
        </>
    );
}
