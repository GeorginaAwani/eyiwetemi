import "../../../../css/admin/plan.css";
import { router } from '@inertiajs/react';
import { useState } from 'react';
import { loading, Unfold } from '../Controls';
import { Ring } from '../Icons';
import { Settings } from './types';

/* ---------------------------------------------------------------- delete */
export function DeleteField({ w, slug }: { w: Settings; slug: { current: string } }) {
    const [asking, setAsking] = useState(false);
    const [busy, setBusy] = useState(false);

    return (
        <div className="k-f k-del" id="f-dl">
            <button className="k-l k-danger" type="button" onClick={() => setAsking(true)}>
                <span>Delete this work</span>
            </button>
            <Unfold show={asking} id="dlU">
                <div className="k-conf">
                    <p>Delete {w.title}? Its chapters and plan go with it.</p>
                    <div className="acts">
                        <button
                            className={`k-btn sm danger${busy ? ' busy' : ''}`}
                            type="button"
                            aria-busy={busy}
                            onClick={() => {
                                setBusy(true);
                                loading(true);
                                router.delete(`/works/${slug.current}`, { onFinish: () => (setBusy(false), loading(false)) });
                            }}
                        >
                            <span>Delete</span>
                            <Ring />
                        </button>
                        <button className="k-l" type="button" onClick={() => setAsking(false)}>
                            <span>Cancel</span>
                        </button>
                    </div>
                </div>
            </Unfold>
        </div>
    );
}
