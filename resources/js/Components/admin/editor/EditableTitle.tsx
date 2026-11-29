import { useLayoutEffect } from 'react';
import { plain } from './shared';

/** A title written in place: plain text, one line; Enter goes on to the page. */
export function EditableTitle({
    el,
    initial,
    placeholder,
    className,
    labelledBy,
    onText,
    onEnter,
}: {
    el: React.RefObject<HTMLHeadingElement>;
    initial: string;
    placeholder: string;
    className: string;
    labelledBy?: string;
    onText: (t: string) => void;
    onEnter: () => void;
}) {
    useLayoutEffect(() => {
        if (el.current) {
            el.current.textContent = initial;
        }
    }, []);

    return (
        <h1
            ref={el}
            className={className}
            id="ti"
            contentEditable
            suppressContentEditableWarning
            data-ph={placeholder}
            aria-labelledby={labelledBy}
            spellCheck
            onKeyDown={(e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    onEnter();
                }
            }}
            onInput={(e) => {
                const t = e.currentTarget;
                if (!t.textContent?.trim()) {
                    t.innerHTML = '';
                }
                onText(plain(t));
            }}
            onPaste={(e) => {
                e.preventDefault();
                document.execCommand('insertText', false, e.clipboardData.getData('text/plain').replace(/\s+/g, ' '));
            }}
        />
    );
}
