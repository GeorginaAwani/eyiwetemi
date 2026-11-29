import { Link } from '@inertiajs/react';
import { useState } from 'react';
import { KSelect, Unfold } from '../Controls';
import NameField from '../NameField';
import { CollectionChoice } from '../../../types/admin';
import { json } from '../../../lib/http';
import { Settings, FormProps } from './types';

/* ---------------------------------------------------------------- a single piece's collection */
export function CollectionField({ w, set, patch, collections }: { w: Settings; set: FormProps['set']; patch: FormProps['patch']; collections: CollectionChoice[] }) {
    const [naming, setNaming] = useState(false);
    const mine = collections.filter((c) => c.kind === w.kind);
    const current = collections.find((c) => c.id === w.collectionId);

    return (
        <div className="k-f" id="f-cl">
            <span className="k-fl" id="l-cl">
                Collection
            </span>
            <KSelect
                className="w-se2"
                id="cl2"
                labelledBy="l-cl"
                value={w.collectionId ? String(w.collectionId) : ''}
                options={[{ value: '', label: 'Not in a collection' }, ...mine.map((c) => ({ value: String(c.id), label: c.title })), { value: '__new', label: 'New collection', add: true }]}
                onPick={(v) => {
                    if (v === '__new') {
                        setNaming(true);

                        return;
                    }
                    setNaming(false);
                    const id = v ? Number(v) : null;
                    set({ collectionId: id }, { collection_id: id });
                }}
            />
            <Unfold show={!!current && !naming} id="clOU">
                {current && (
                    <Link className="k-l w-clo" href={`/works/${current.slug}?tab=chapters`}>
                        <span>Open {current.title}</span>
                    </Link>
                )}
            </Unfold>
            <NameField
                show={naming}
                placeholder="Collection name"
                onCancel={() => {
                    setNaming(false);
                    document.getElementById('cl2')?.focus();
                }}
                onCreate={async (name) => {
                    const { data } = await json<{ taken: { title: string } | null }>('GET', '/works/title-taken?title=' + encodeURIComponent(name));
                    if (data.taken) {
                        return `You already have a work called ${data.taken.title}.`;
                    }
                    const saved = await patch({ new_collection: name });
                    if (!saved) {
                        return 'That didn’t work. Try again.';
                    }
                    set({ collectionId: saved.collectionId });
                    setNaming(false);
                    document.getElementById('cl2')?.focus();

                    return null;
                }}
            />
        </div>
    );
}
