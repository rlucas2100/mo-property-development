import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { update as saveReading } from '@/routes/admin/reading';
import type { ReadingSettings } from '@/types';

/*
| Reading settings: font, text size, spacing, a soft page tint and less
| movement. Staff keep theirs on their account (saved through the admin);
| visitors keep theirs in this browser only.
*/

const STORAGE_KEY = 'reading';

export const READING_DEFAULTS: ReadingSettings = {
    font: 'lexend',
    size: 'normal',
    spacing: 'normal',
    tint: false,
    motion: 'auto',
    voice: null,
    rate: 1,
    summaries_first: true,
};

const current = ref<ReadingSettings>({ ...READING_DEFAULTS });
let saveTimer: ReturnType<typeof setTimeout> | undefined;

function stored(): Partial<ReadingSettings> {
    if (typeof window === 'undefined') {
        return {};
    }

    try {
        return JSON.parse(
            window.localStorage.getItem(STORAGE_KEY) ?? '{}',
        ) as Partial<ReadingSettings>;
    } catch {
        return {};
    }
}

/** Put the settings on the page (classes on <html>). */
export function applyReading(settings?: ReadingSettings | null): void {
    current.value = {
        ...READING_DEFAULTS,
        ...(settings ?? stored()),
    };

    if (typeof document === 'undefined') {
        return;
    }

    const html = document.documentElement;
    const value = current.value;

    // Collect first: the class list changes as classes are removed.
    const old = Array.from(html.classList).filter((name) =>
        name.startsWith('reading-'),
    );
    html.classList.remove(...old);

    if (value.font !== 'lexend') {
        html.classList.add(`reading-font-${value.font}`);
    }

    if (value.size !== 'normal') {
        html.classList.add(`reading-size-${value.size}`);
    }

    if (value.spacing === 'wide') {
        html.classList.add('reading-spacing-wide');
    }

    if (value.tint) {
        html.classList.add('reading-tint');
    }

    if (value.motion === 'reduce') {
        html.classList.add('reading-motion-reduce');
    }
}

export function useReading() {
    const page = usePage();
    const signedIn = computed(() => page.props.auth?.user != null);

    function update(changes: Partial<ReadingSettings>): void {
        const next = { ...current.value, ...changes };

        if (signedIn.value) {
            applyReading(next);
            // Wait until the slider or buttons settle, then save once.
            clearTimeout(saveTimer);
            saveTimer = setTimeout(() => {
                router.put(saveReading.url(), current.value, {
                    preserveScroll: true,
                    preserveState: true,
                });
            }, 700);
        } else {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(next));
            applyReading(next);
        }
    }

    return { settings: current, update, signedIn };
}
