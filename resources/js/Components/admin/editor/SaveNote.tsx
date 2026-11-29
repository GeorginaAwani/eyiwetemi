import "../../../../css/admin/write.css";
import { Flash } from './publish';
import { Alert, CloudOff, Saved as Tick } from '../Icons';
import { SaveState } from './types';

/* ---------------------------------------------------------------- pieces of the page */
const FLASH = { pub: 'Published', upd: 'Updated', sch: 'Scheduled', unpub: 'Unpublished' } as const;

export function SaveNote({ state, flash, id }: { state: SaveState; flash: Flash; id: string }) {
    const shown = flash && state !== 'bad' ? FLASH[flash] : null;

    const off = !shown && state === 'off';

    return (
        <span className={`k-saved${off ? ' off' : ''}`} id={id} aria-live="polite" data-s={shown || off ? 'saved' : state}>
            <span className="i">{shown ? <Tick /> : off ? <CloudOff size={15} /> : state === 'saving' ? <span className="w-rg" /> : state === 'bad' ? <Alert /> : <Tick />}</span>
            <span className="t">{shown ?? (off ? 'On this device' : state === 'saving' ? 'Saving…' : state === 'bad' ? 'Not saved' : 'Saved')}</span>
        </span>
    );
}
