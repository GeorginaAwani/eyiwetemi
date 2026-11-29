import "../../../../css/admin/newsletter.css";
import { useEffect, useRef, useState } from 'react';

/* ------------------------------------------------------------------ plain lines (no formatting in the email's opening) */
export function Lines({ id, value, placeholder, onChange }: { id: string; value: string; placeholder: string; onChange: (v: string) => void }) {
    const box = useRef<HTMLDivElement>(null);
    const [empty, setEmpty] = useState(!value.trim());

    useEffect(() => {
        if (box.current) {
            box.current.innerText = value;
        }
        /* only the first value: after that the box is hers */
    }, []);

    return (
        <div className="nw-tw">
            <div
                className="nw-ta"
                id={id}
                ref={box}
                contentEditable
                role="textbox"
                aria-multiline="true"
                spellCheck
                suppressContentEditableWarning
                onInput={(e) => {
                    const v = (e.currentTarget as HTMLDivElement).innerText.replace(/\n{3,}/g, '\n\n');
                    setEmpty(!v.trim());
                    onChange(v);
                }}
                onPaste={(e) => {
                    e.preventDefault();
                    document.execCommand('insertText', false, e.clipboardData.getData('text/plain'));
                }}
                onKeyDown={(e) => {
                    if ((e.ctrlKey || e.metaKey) && /^[bi]$/i.test(e.key)) {
                        e.preventDefault();
                    }
                }}
            />
            <span className={`nw-ph${empty ? ' on' : ''}`} aria-hidden="true">
                {placeholder}
            </span>
        </div>
    );
}
