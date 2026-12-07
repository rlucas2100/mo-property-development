/* Shared looks for form boxes, so every form feels the same. */
export const fieldClass =
    'block min-h-11 w-full rounded-lg border border-input bg-card px-3 py-2 text-base text-foreground shadow-xs outline-none transition-[border-color,box-shadow] placeholder:text-muted-foreground/70 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/25 disabled:cursor-not-allowed disabled:opacity-60 aria-[invalid=true]:border-destructive';

export type Tone = 'neutral' | 'brand' | 'info' | 'good' | 'warn' | 'bad';

export const toneClass: Record<Tone, string> = {
    neutral: 'bg-muted text-muted-foreground',
    brand: 'bg-tyrian-100 text-tyrian-800 dark:bg-tyrian-900 dark:text-tyrian-100',
    info: 'bg-sky-100 text-sky-900 dark:bg-sky-950 dark:text-sky-200',
    good: 'bg-good-soft text-good',
    warn: 'bg-warn-soft text-warn',
    bad: 'bg-bad-soft text-bad',
};

const tones: Record<string, Tone> = {
    new: 'brand',
    open: 'warn',
    waiting: 'warn',
    pending: 'warn',
    scheduled: 'info',
    booked: 'info',
    in_progress: 'info',
    contacted: 'info',
    viewing: 'info',
    viewing_booked: 'info',
    offered: 'info',
    confirmed: 'good',
    resolved: 'good',
    closed: 'neutral',
    done: 'good',
    completed: 'good',
    paid: 'good',
    sent: 'good',
    active: 'good',
    upcoming: 'info',
    ending: 'warn',
    current: 'good',
    ok: 'good',
    valid: 'good',
    available: 'good',
    soon: 'warn',
    due: 'warn',
    due_soon: 'warn',
    expiring: 'warn',
    let: 'neutral',
    ended: 'neutral',
    cancelled: 'neutral',
    spam: 'neutral',
    draft: 'neutral',
    overdue: 'bad',
    expired: 'bad',
    missing: 'bad',
    failed: 'bad',
    arrears: 'bad',
    emergency: 'bad',
    urgent: 'warn',
    routine: 'neutral',
    low: 'neutral',
};

export function toneFor(status: string | null | undefined): Tone {
    return tones[status ?? ''] ?? 'neutral';
}
