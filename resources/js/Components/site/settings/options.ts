export const NOTIFY: { key: string; label: string }[] = [
    { key: 'chapters', label: 'New chapters in novels I follow' },
    { key: 'notes', label: 'Notes on works I follow' },
    { key: 'replies', label: 'Replies to my comments' },
    { key: 'new', label: 'New work I haven’t followed yet' },
];

export const SEGS: { k: 'size' | 'font' | 'width' | 'lines'; label: string; options: [string | number, string][] }[] = [
    {
        k: 'size',
        label: 'Text size',
        options: [
            [1, 'S'],
            [2, 'M'],
            [3, 'L'],
            [4, 'XL'],
        ],
    },
    {
        k: 'font',
        label: 'Font',
        options: [
            ['serif', 'Serif'],
            ['sans', 'Sans'],
        ],
    },
    {
        k: 'width',
        label: 'Line width',
        options: [
            ['narrow', 'Narrow'],
            ['wide', 'Wide'],
        ],
    },
    {
        k: 'lines',
        label: 'Spacing',
        options: [
            ['close', 'Close'],
            ['airy', 'Airy'],
        ],
    },
];
