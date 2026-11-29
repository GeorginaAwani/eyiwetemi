import "../../../../css/admin/plan.css";
import { useLayoutEffect, useRef } from 'react';

/* ---------------------------------------------------------------- notes: small rich text, markdown shortcuts as she types and on paste */
function inline(t: string) {
    return t
        .replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' })[c]!)
        .replace(/\*\*([^*]+)\*\*/g, '<b>$1</b>')
        .replace(/(^|[^*])\*([^*]+)\*/g, '$1<i>$2</i>');
}

function md2html(text: string) {
    let h = '';
    let ul = false;
    let para: string[] = [];
    const flush = () => {
        if (para.length) {
            h += '<p>' + para.map(inline).join('<br>') + '</p>';
            para = [];
        }
    };
    for (const line of text.replace(/\r/g, '').split('\n')) {
        const li = line.match(/^\s*[-*]\s+(.*)$/);
        if (li) {
            flush();
            if (!ul) {
                h += '<ul>';
                ul = true;
            }
            h += `<li>${inline(li[1])}</li>`;
            continue;
        }
        if (ul) {
            h += '</ul>';
            ul = false;
        }
        if (!line.trim()) {
            flush();
        } else {
            para.push(line);
        }
    }
    flush();

    return h + (ul ? '</ul>' : '');
}

export function NotesField({ html, placeholder, big = false, label, labelledBy, onSave }: { html: string; placeholder: string; big?: boolean; label?: string; labelledBy?: string; onSave: (h: string) => void }) {
    const el = useRef<HTMLDivElement>(null);
    const timer = useRef(0);
    useLayoutEffect(() => {
        if (el.current) {
            el.current.innerHTML = html;
        }
    }, []);
    const save = () => {
        window.clearTimeout(timer.current);
        timer.current = window.setTimeout(() => onSave(el.current?.innerHTML ?? ''), 600);
    };

    return (
        <div
            ref={el}
            className={`pl-notes${big ? ' big' : ''} ed md`}
            contentEditable
            suppressContentEditableWarning
            role="textbox"
            aria-multiline="true"
            aria-label={label}
            aria-labelledby={labelledBy}
            data-ph={placeholder}
            spellCheck
            onInput={(e) => {
                const s = getSelection();
                const node = s?.anchorNode;
                if (node && node.nodeType === 3 && (e.nativeEvent as InputEvent).data === '*') {
                    const t = node.textContent ?? '';
                    const upto = t.slice(0, s!.anchorOffset);
                    const m = upto.match(/\*\*([^*]+)\*\*$/) ?? upto.match(/(?:^|[^*])\*([^*]+)\*$/);
                    if (m) {
                        const whole = m[0].startsWith('**') ? m[0] : m[0].replace(/^[^*]/, '');
                        const r = document.createRange();
                        r.setStart(node, upto.length - whole.length);
                        r.setEnd(node, upto.length);
                        s!.removeAllRanges();
                        s!.addRange(r);
                        document.execCommand('insertHTML', false, (whole.startsWith('**') ? '<b>' : '<i>') + inline(m[1]) + (whole.startsWith('**') ? '</b>' : '</i>') + '&#8203;');
                    }
                }
                if (node && node.nodeType === 3 && /^[-*]\s$/.test((node.textContent ?? '').slice(0, 2)) && (e.nativeEvent as InputEvent).data === ' ' && s!.anchorOffset === 2) {
                    const r = document.createRange();
                    r.setStart(node, 0);
                    r.setEnd(node, 2);
                    s!.removeAllRanges();
                    s!.addRange(r);
                    document.execCommand('delete');
                    document.execCommand('insertUnorderedList');
                }
                save();
            }}
            onKeyDown={(e) => {
                if ((e.ctrlKey || e.metaKey) && (e.key === 'b' || e.key === 'i')) {
                    e.preventDefault();
                    document.execCommand(e.key === 'b' ? 'bold' : 'italic');
                    save();
                }
            }}
            onPaste={(e) => {
                const t = e.clipboardData.getData('text/plain');
                e.preventDefault();
                document.execCommand('insertHTML', false, md2html(t));
                save();
            }}
        />
    );
}
