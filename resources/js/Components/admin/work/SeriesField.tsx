import "../../../../css/admin/newsletter.css";
import { useState } from 'react';
import { KSelect, SaveState, Unfold } from '../Controls';
import NameField from '../NameField';
import { SeriesChoice } from '../../../types/admin';
import { json } from '../../../lib/http';
import { Settings, FormProps } from './types';

/* ---------------------------------------------------------------- series */
export function SeriesField({ w, set, series, setSeries, setSave }: { w: Settings; set: FormProps['set']; series: SeriesChoice[]; setSeries: (s: SeriesChoice[]) => void; setSave: (s: SaveState) => void }) {
    const [naming, setNaming] = useState<'' | 'new' | 'rename'>('');
    const current = series.find((s) => s.id === w.seriesId);
    const books = Math.max(4, (current?.books ?? 0) + (w.seriesId ? 0 : 1), w.seriesPosition);

    return (
        <div className="k-f" id="f-se">
            <span className="k-fl" id="l-se">
                Series
            </span>
            <div className="k-serrow">
                <KSelect
                    className="w-se2"
                    id="se2"
                    labelledBy="l-se"
                    value={w.seriesId ? String(w.seriesId) : ''}
                    options={[{ value: '', label: 'Not in a series' }, ...series.map((s) => ({ value: String(s.id), label: s.name })), { value: '__new', label: 'New series', add: true }]}
                    onPick={(v) => {
                        if (v === '__new') {
                            setNaming('new');

                            return;
                        }
                        setNaming('');
                        const id = v ? Number(v) : null;
                        const position = id ? (series.find((s) => s.id === id)?.books ?? 0) + 1 : 1;
                        set({ seriesId: id, seriesPosition: position }, { series_id: id, ...(id ? { series_position: position } : {}) });
                        if (id) {
                            setSeries(series.map((s) => (s.id === id ? { ...s, books: s.books + 1 } : s.id === w.seriesId ? { ...s, books: s.books - 1 } : s)));
                        }
                    }}
                />
                <Unfold show={!!w.seriesId} id="bkU">
                    <span className="k-fl k-vh" id="l-bk">
                        Book
                    </span>
                    <KSelect
                        className="bk"
                        id="bk"
                        labelledBy="l-bk"
                        value={String(w.seriesPosition)}
                        options={Array.from({ length: books }, (_, i) => ({ value: String(i + 1), label: `Book ${i + 1}` }))}
                        onPick={(v) => set({ seriesPosition: Number(v) }, { series_position: Number(v) })}
                    />
                </Unfold>
            </div>
            <NameField
                show={naming !== ''}
                placeholder={naming === 'rename' ? 'New name' : 'Series name'}
                initial={naming === 'rename' ? (current?.name ?? '') : ''}
                action={naming === 'rename' ? 'Save' : 'Create'}
                onCancel={() => {
                    setNaming('');
                    document.getElementById('se2')?.focus();
                }}
                onCreate={async (name) => {
                    const renaming = naming === 'rename' && current;
                    setSave('saving');
                    const { status, data } = await json<{ series: SeriesChoice; errors: Record<string, string[]> }>(renaming ? 'PATCH' : 'POST', renaming ? `/series/${current.id}` : '/series', {
                        name,
                    });
                    if ((status !== 200 && status !== 201) || !data.series) {
                        setSave('saved');

                        return data.errors?.name?.[0] ?? (status === 0 ? 'No connection. Try again.' : 'That didn’t work. Try again.');
                    }
                    const made = data.series;
                    if (renaming) {
                        setSeries(series.map((s) => (s.id === made.id ? made : s)));
                        setSave('saved');
                    } else {
                        setSeries([...series, { ...made, books: 1 }].sort((a, b) => a.name.localeCompare(b.name)));
                        set({ seriesId: made.id, seriesPosition: 1 }, { series_id: made.id, series_position: 1 });
                    }
                    setNaming('');
                    document.getElementById('se2')?.focus();

                    return null;
                }}
            />
            <Unfold show={!!w.seriesId && naming === ''} id="seRU">
                <button className="w-act" type="button" onClick={() => setNaming('rename')}>
                    Rename this series
                </button>
            </Unfold>
        </div>
    );
}
