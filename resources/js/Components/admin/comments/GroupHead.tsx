import "../../../../css/admin/people.css";
import { ReactNode } from 'react';
import Cover from '../Cover';
import { hl } from './hl';
import { GroupWork } from './types';

export function GroupHead({ g, q, right }: { g: { work: GroupWork; title: string; sub: string; new: number }; q: string; right: ReactNode }) {
    return (
        <div className="b-gh">
            <Cover cover={g.work.cover} title={g.work.title} style={{ width: 30, height: 45 }} />
            <div className="tt">
                <h2>{hl(g.title, q)}</h2>
                <span className="k-meta">{g.sub}</span>
            </div>
            {g.new > 0 && <span className="cm-new">{g.new} new</span>}
            {right}
        </div>
    );
}
