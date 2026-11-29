import "../../../../css/admin/newsletter.css";
/** The subscribers over the last twelve months. */
export function Spark({ vals, w = 300, h = 64 }: { vals: number[]; w?: number; h?: number }) {
    if (vals.length < 2) {
        return null;
    }
    const lo = Math.min(...vals) * 0.9;
    const hi = Math.max(...vals);
    const span = hi - lo || 1;
    const pts = vals.map((v, i) => [Math.round(((i * w) / (vals.length - 1)) * 10) / 10, Math.round((h - 4 - ((v - lo) / span) * (h - 10)) * 10) / 10]);
    const [x, y] = pts[pts.length - 1];

    return (
        <svg className="nw-spark" width={w} height={h} viewBox={`-2 -2 ${w + 4} ${h + 4}`} fill="none" aria-label="Subscribers over the last 12 months" role="img" focusable="false">
            <path d={'M' + pts.map((p) => p.join(',')).join(' L')} stroke="currentColor" strokeWidth="1.8" strokeLinejoin="round" strokeLinecap="round" pathLength={1} className="nw-sp" />
            <circle cx={x} cy={y} r="3.2" fill="currentColor" />
        </svg>
    );
}
