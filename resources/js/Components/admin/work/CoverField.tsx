import { useRef, useState } from 'react';
import { FieldError, loading, SaveState } from '../Controls';
import Cover from '../Cover';
import { CoverData } from '../../../types/works';
import { Plus } from '../Icons';
import { json, xsrf } from '../../../lib/http';
import { Settings, FormProps } from './types';

/* ---------------------------------------------------------------- cover */
export function CoverField({ w, set, slug, setSave }: { w: Settings; set: FormProps['set']; slug: { current: string }; setSave: (s: SaveState) => void }) {
    const file = useRef<HTMLInputElement>(null);
    const [error, setError] = useState('');

    async function upload(f: File) {
        setError('');
        setSave('saving');
        loading(true);
        const body = new FormData();
        body.append('cover', f);
        try {
            const res = await fetch(`/works/${slug.current}/cover`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': xsrf() },
                body,
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                setError(data.errors?.cover?.[0] ?? 'That picture couldn’t be saved. Try again.');
                setSave('bad');

                return;
            }
            set({ cover: data.cover, hasCover: true });
            setSave('saved');
        } catch {
            setError('No connection. Try again.');
            setSave('bad');
        } finally {
            loading(false);
            if (file.current) {
                file.current.value = '';
            }
        }
    }

    async function remove() {
        setError('');
        setSave('saving');
        const { status, data } = await json<{ cover: CoverData }>('DELETE', `/works/${slug.current}/cover`);
        if (status !== 200 || !data.cover) {
            setSave('bad');

            return;
        }
        set({ cover: data.cover, hasCover: false });
        setSave('saved');
    }

    return (
        <div className="k-f" id="f-co">
            <span className="k-fl" id="l-co">
                Cover
            </span>
            <div className="k-covrow">
                <Cover cover={w.cover} title={w.title} className="k-cov big" />
                <div className="k-links">
                    <button className="k-l" type="button" onClick={() => file.current?.click()}>
                        <Plus />
                        <span>Change</span>
                    </button>
                    {w.hasCover && (
                        <button className="k-l" type="button" onClick={remove}>
                            <span>Remove</span>
                        </button>
                    )}
                </div>
                <input type="file" ref={file} accept="image/jpeg,image/png,image/webp" hidden onChange={(e) => e.target.files?.[0] && upload(e.target.files[0])} />
            </div>
            <FieldError message={error} />
        </div>
    );
}
