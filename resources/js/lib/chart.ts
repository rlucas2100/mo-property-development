import { count, money } from '@/lib/format';

/** What the numbers in a chart are. Money is always in pence. */
export type Unit = 'money' | 'count' | 'percent' | 'seconds';

/** One line or set of bars. `slot` picks the fixed chart colour (1 to 5). */
export type Series = {
    key: string;
    label: string;
    values: number[];
    slot?: number;
};

/** A value written out in full, for tooltips, tables and labels. */
export function formatValue(value: number, unit: Unit): string {
    switch (unit) {
        case 'money':
            // Whole pounds: pence are noise in a chart or a summary.
            return money(Math.round(value / 100) * 100);
        case 'percent':
            return `${Math.round(value * 10) / 10}%`;
        case 'seconds':
            return value >= 60
                ? `${Math.floor(value / 60)} min ${Math.round(value % 60)} sec`
                : `${Math.round(value)} sec`;
        default:
            return count(Math.round(value));
    }
}

const whole = new Intl.NumberFormat('en-GB', { maximumFractionDigits: 0 });
const compact = new Intl.NumberFormat('en-GB', {
    notation: 'compact',
    maximumFractionDigits: 1,
});

/** Axis ticks: in full below 10,000, short above it (10K, 20K). One style per axis. */
export function formatTick(value: number, unit: Unit, max: number): string {
    const scale = unit === 'money' ? 100 : 1;
    const short = max / scale >= 10000;
    const text = (short ? compact : whole).format(value / scale);

    if (unit === 'money') {
        return `£${text}`;
    }

    return unit === 'percent' ? `${text}%` : text;
}

/** The CSS colour token for a chart slot, so swatches follow light and dark mode. */
export function slotVar(slot: number): string {
    return `var(--chart-${Math.min(Math.max(slot, 1), 5)})`;
}

export function readVar(name: string, fallback: string): string {
    if (typeof window === 'undefined') {
        return fallback;
    }

    return (
        getComputedStyle(document.documentElement)
            .getPropertyValue(name)
            .trim() || fallback
    );
}

/** Mix a hex colour towards another (used for the hover lift on bars). */
export function mix(hex: string, toward: string, amount: number): string {
    const parse = (h: string) => {
        const n = parseInt(h.replace('#', '').slice(0, 6), 16);

        return [(n >> 16) & 255, (n >> 8) & 255, n & 255];
    };

    if (!/^#[0-9a-f]{6}/i.test(hex) || !/^#[0-9a-f]{6}/i.test(toward)) {
        return hex;
    }

    const a = parse(hex);
    const b = parse(toward);

    return `#${a
        .map((v, i) =>
            Math.round(v + (b[i] - v) * amount)
                .toString(16)
                .padStart(2, '0'),
        )
        .join('')}`;
}

export function reducedMotion(): boolean {
    return (
        window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
        document.documentElement.classList.contains('reading-motion-reduce')
    );
}
