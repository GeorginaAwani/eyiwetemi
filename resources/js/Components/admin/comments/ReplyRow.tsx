import "../../../../css/admin/people.css";
import { Av, PI } from '../People';
import { hl } from './hl';
import { Reply, Props } from './types';

export function ReplyRow({ r, me, q }: { r: Reply; me: Props['me']; q: string }) {
    return (
        <div className="cm-rp" data-r={r.id}>
            <Av seed={r.seed} size={28} me={r.me} photo={me.photo} />
            <div className="bd">
                <div className="hd">
                    <b>{r.me ? me.name.split(' ')[0] : r.who}</b>
                    {r.me && <span className="cm-at">Author</span>}
                    {r.wait ? (
                        <span className="tm cm-wait">
                            {PI.cloud}
                            Waiting to send
                        </span>
                    ) : (
                        <span className="tm">{r.at}</span>
                    )}
                </div>
                <p>{hl(r.text, q)}</p>
            </div>
        </div>
    );
}
