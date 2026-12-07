/* Money, dates and counts written the way people in the UK expect. */

const gbp = new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: 'GBP',
});
const gbpWhole = new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: 'GBP',
    maximumFractionDigits: 0,
});
const number = new Intl.NumberFormat('en-GB');

/** Pence to "£925" or "£925.50" (pence shown only when there are some). */
export function money(
    pence: number | null | undefined,
    options: { always?: boolean } = {},
): string {
    if (pence === null || pence === undefined || Number.isNaN(pence)) {
        return '';
    }

    const pounds = pence / 100;

    return options.always || pence % 100 !== 0
        ? gbp.format(pounds)
        : gbpWhole.format(pounds);
}

/** Pence to a plain "925.50" for a money box. */
export function poundsInput(pence: number | null | undefined): string {
    if (pence === null || pence === undefined) {
        return '';
    }

    return (pence / 100).toFixed(pence % 100 === 0 ? 0 : 2);
}

export function count(value: number | null | undefined): string {
    return number.format(value ?? 0);
}

/** "1 room", "3 rooms". */
export function plural(n: number, one: string, many?: string): string {
    return `${count(n)} ${n === 1 ? one : (many ?? `${one}s`)}`;
}

function toDate(value: string | Date | null | undefined): Date | null {
    if (!value) {
        return null;
    }

    if (value instanceof Date) {
        return value;
    }

    // A plain "2026-12-07" is a calendar day, not midnight in another time zone.
    const day = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);

    if (day) {
        return new Date(Number(day[1]), Number(day[2]) - 1, Number(day[3]));
    }

    const parsed = new Date(value);

    return Number.isNaN(parsed.getTime()) ? null : parsed;
}

type DateStyle =
    | 'day'
    | 'short'
    | 'long'
    | 'weekday'
    | 'shortWeekday'
    | 'time'
    | 'dateTime';

const formats: Record<DateStyle, Intl.DateTimeFormatOptions> = {
    day: { day: 'numeric', month: 'long' },
    short: { day: 'numeric', month: 'short', year: 'numeric' },
    long: { day: 'numeric', month: 'long', year: 'numeric' },
    weekday: { weekday: 'long', day: 'numeric', month: 'long' },
    shortWeekday: { weekday: 'short', day: 'numeric', month: 'short' },
    time: { hour: 'numeric', minute: '2-digit', hour12: true },
    dateTime: {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        hour: 'numeric',
        minute: '2-digit',
        hour12: true,
    },
};

/** "7 December 2026", "Mon 7 Dec, 2:30pm" and so on. */
export function date(
    value: string | Date | null | undefined,
    style: DateStyle = 'long',
): string {
    const d = toDate(value);

    if (!d) {
        return '';
    }

    const options = { ...formats[style] };

    // Dates this year don't need the year.
    if (
        (style === 'long' || style === 'short') &&
        d.getFullYear() === new Date().getFullYear()
    ) {
        delete options.year;
    }

    return new Intl.DateTimeFormat('en-GB', options)
        .format(d)
        .replace(/\s?([ap])m/, '$1m')
        .replace(':00', '');
}

const relativeFormat = new Intl.RelativeTimeFormat('en-GB', {
    numeric: 'auto',
});

/** "5 minutes ago", "yesterday", "in 3 days". */
export function relative(value: string | Date | null | undefined): string {
    const d = toDate(value);

    if (!d) {
        return '';
    }

    const seconds = Math.round((d.getTime() - Date.now()) / 1000);
    const steps: [Intl.RelativeTimeFormatUnit, number][] = [
        ['year', 31536000],
        ['month', 2592000],
        ['week', 604800],
        ['day', 86400],
        ['hour', 3600],
        ['minute', 60],
    ];

    for (const [unit, size] of steps) {
        if (Math.abs(seconds) >= size) {
            return relativeFormat.format(Math.round(seconds / size), unit);
        }
    }

    return 'just now';
}

export function initials(name: string | null | undefined): string {
    return (name ?? '')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join('');
}

/** Today as "2026-12-07" in the visitor's own time zone. */
export function today(): string {
    const d = new Date();

    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}
