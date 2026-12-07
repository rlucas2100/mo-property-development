/* Small helpers for the statistics page. */
import { formatValue } from '@/lib/chart';
import type { AnalyticsCard, CardFormat } from '@/types/analytics';

const oneDecimal = (n: number) => Math.round(n * 10) / 10;

/** A card's value in words: "£91,718", "5.8 days", "2 min 16 sec". */
export function formatCard(value: number | null, format: CardFormat): string {
    if (value === null) {
        return 'None yet';
    }

    switch (format) {
        case 'money':
            return formatValue(value, 'money');
        case 'percent':
            return formatValue(value, 'percent');
        case 'duration':
            return formatValue(value, 'seconds');
        case 'decimal':
            return String(oneDecimal(value));
        case 'hours':
            return hours(value);
        case 'days':
            return `${oneDecimal(value)} ${oneDecimal(value) === 1 ? 'day' : 'days'}`;
        default:
            return formatValue(value, 'count');
    }
}

/** Money in whole pounds, for statistics: "£91,718". */
export function pounds(pence: number): string {
    return formatValue(pence, 'money');
}

/** Hours in the clearest unit: "40 min", "6 hours", "3 days". */
export function hours(value: number | null): string {
    if (value === null) {
        return 'None yet';
    }

    if (value < 1) {
        return `${Math.max(1, Math.round(value * 60))} min`;
    }

    if (value >= 48) {
        return `${oneDecimal(value / 24)} days`;
    }

    const h = oneDecimal(value);

    return `${h} ${h === 1 ? 'hour' : 'hours'}`;
}

/** Which way is good news for a card, in the form StatCard expects. */
export function goodWhen(card: AnalyticsCard): 'up' | 'down' | 'either' {
    if (card.good === null || card.change === null || card.change === 0) {
        return 'either';
    }

    return card.change > 0 === card.good ? 'up' : 'down';
}

/** "35%" or a dash-free "Not enough yet" when there's nothing to divide. */
export function percent(value: number | null): string {
    return value === null ? 'Not enough yet' : formatValue(value, 'percent');
}

/** Whether a list of numbers has anything to draw. */
export function hasValues(values: number[]): boolean {
    return values.some((v) => v > 0);
}
