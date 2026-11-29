import { plainName } from '../../../lib/tone';

export const fold = (s: string) => plainName(s).toLowerCase();

export const host = (u: string) => {
    try {
        return new URL(u).host.replace(/^www\./, '');
    } catch {
        return u;
    }
};

export const size = (n: number) => (n > 1048576 ? `${(n / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(n / 1024))} KB`);

export const textOf = (html: string) => {
    const t = document.createElement('template');
    t.innerHTML = html;

    return t.content.textContent ?? '';
};
