import { ReactNode } from 'react';
import { ALERT } from '@/Components/site/settings/icons';

export type Help = { node: ReactNode; bad?: boolean } | null;

export const bad = (text: ReactNode): Help => ({
    bad: true,
    node: (
        <>
            <span className="au-bi">{ALERT}</span>
            {text}
        </>
    ),
});
