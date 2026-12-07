<script setup lang="ts">
/*
 * Visits by day of the week and hour of the day: darker squares are busier.
 * Point at a square, or tab to the grid and use the arrow keys, to read its
 * number. Every figure is also in the table underneath.
 */
import { computed, ref } from 'vue';
import { count } from '@/lib/format';

const props = withDefaults(
    defineProps<{
        title: string;
        /** Monday to Sunday. */
        days: string[];
        /** "midnight", "1am" ... "11pm". */
        hours: string[];
        /** values[day][hour] */
        values: number[][];
        max: number;
        summary?: string | null;
    }>(),
    { summary: null },
);

const active = ref<{ d: number; h: number } | null>(null);
const spoken = ref('');

/* Square root, so quiet hours still show against the busiest one. */
function shade(value: number): string {
    if (!value || !props.max) {
        return 'var(--muted)';
    }

    const strength = Math.round(16 + Math.sqrt(value / props.max) * 84);

    return `color-mix(in oklab, var(--chart-1) ${strength}%, var(--card))`;
}

const legend = [0.06, 0.25, 0.5, 0.75, 1].map((t) =>
    shade(Math.max(1, t * props.max)),
);

const until = (h: number) => props.hours[(h + 1) % 24] ?? '';
const words = (d: number, h: number) =>
    `${props.days[d]}, ${props.hours[h]} to ${until(h)}: ${count(props.values[d]?.[h] ?? 0)} ${(props.values[d]?.[h] ?? 0) === 1 ? 'visit' : 'visits'}`;

const busiest = computed(() => {
    let best = { d: 0, h: 0, v: -1 };
    props.values.forEach((row, d) =>
        row.forEach((v, h) => {
            if (v > best.v) {
                best = { d, h, v };
            }
        }),
    );

    return best;
});

const tip = computed(() => {
    if (!active.value) {
        return null;
    }

    const { d, h } = active.value;

    return {
        text: words(d, h),
        left: `${((h + 0.5) / 24) * 100}%`,
        top: `${(d / 7) * 100}%`,
        shift: h < 4 ? '0%' : h > 19 ? '-100%' : '-50%',
    };
});

function show(d: number, h: number, speak = false): void {
    active.value = { d: Math.min(Math.max(d, 0), 6), h: (h + 24) % 24 };

    if (speak) {
        spoken.value = words(active.value.d, active.value.h);
    }
}

function onKey(event: KeyboardEvent): void {
    const at = active.value ?? { d: busiest.value.d, h: busiest.value.h };
    const moves: Record<string, [number, number]> = {
        ArrowRight: [0, 1],
        ArrowLeft: [0, -1],
        ArrowDown: [1, 0],
        ArrowUp: [-1, 0],
    };

    if (event.key === 'Home') {
        show(at.d, 0, true);
    } else if (event.key === 'End') {
        show(at.d, 23, true);
    } else if (event.key in moves) {
        show(at.d + moves[event.key][0], at.h + moves[event.key][1], true);
    } else {
        return;
    }

    event.preventDefault();
}

const ticks = [0, 3, 6, 9, 12, 15, 18, 21];
</script>

<template>
    <figure class="space-y-3">
        <div class="grid grid-cols-[2.5rem_minmax(0,1fr)] gap-x-2 gap-y-1.5">
            <span aria-hidden="true" />
            <div
                class="grid grid-cols-[repeat(24,minmax(0,1fr))] text-xs text-muted-foreground"
                aria-hidden="true"
            >
                <span
                    v-for="h in ticks"
                    :key="h"
                    class="col-span-3 truncate"
                    :class="h % 6 === 0 ? '' : 'max-sm:invisible'"
                    :style="{ gridColumnStart: h + 1 }"
                >
                    {{ hours[h] }}
                </span>
            </div>

            <div
                class="grid grid-rows-7 gap-[2px] text-sm text-muted-foreground"
                aria-hidden="true"
            >
                <span
                    v-for="day in days"
                    :key="day"
                    class="flex h-6 items-center sm:h-7"
                    >{{ day.slice(0, 3) }}</span
                >
            </div>

            <div
                class="relative rounded-md focus-visible:outline-3 focus-visible:outline-offset-4 focus-visible:outline-ring"
                tabindex="0"
                role="img"
                :aria-label="`${title}. ${summary ?? ''} Use the arrow keys to read each hour, or the table below.`"
                @keydown="onKey"
                @focus="
                    show(active?.d ?? busiest.d, active?.h ?? busiest.h, true)
                "
                @blur="active = null"
                @pointerleave="active = null"
            >
                <div
                    class="grid grid-cols-[repeat(24,minmax(0,1fr))] grid-rows-7 gap-[2px]"
                >
                    <template v-for="(row, d) in values" :key="d">
                        <span
                            v-for="(value, h) in row"
                            :key="h"
                            class="h-6 rounded-[3px] sm:h-7"
                            :class="
                                active && active.d === d && active.h === h
                                    ? 'ring-2 ring-foreground ring-offset-1 ring-offset-card'
                                    : ''
                            "
                            :style="{ background: shade(value) }"
                            @pointerenter="show(d, h)"
                        />
                    </template>
                </div>
                <p
                    v-if="tip"
                    class="pointer-events-none absolute z-10 -mt-2 rounded-lg border border-border bg-card px-3 py-1.5 text-sm font-medium whitespace-nowrap shadow-lg"
                    :style="{
                        left: tip.left,
                        top: tip.top,
                        transform: `translate(${tip.shift}, -100%)`,
                    }"
                    aria-hidden="true"
                >
                    {{ tip.text }}
                </p>
            </div>
        </div>
        <p class="sr-only" aria-live="polite">{{ spoken }}</p>

        <div
            class="flex items-center gap-2 pl-[3rem] text-sm text-muted-foreground"
            aria-hidden="true"
        >
            <span>Quieter</span>
            <span
                v-for="(colour, i) in legend"
                :key="i"
                class="size-4 rounded-[3px]"
                :style="{ background: colour }"
            />
            <span>Busier</span>
        </div>

        <figcaption v-if="summary" class="text-muted-foreground">
            {{ summary }}
        </figcaption>

        <details class="group">
            <summary
                class="inline-flex min-h-11 cursor-pointer items-center font-medium text-primary underline underline-offset-4"
            >
                <span class="group-open:hidden"
                    >Show these figures as a table</span
                >
                <span class="hidden group-open:inline">Hide the table</span>
            </summary>
            <div class="mt-2 overflow-x-auto">
                <table class="tabular w-full text-sm">
                    <caption class="sr-only">
                        {{ title }}
                    </caption>
                    <thead>
                        <tr
                            class="border-b border-border text-muted-foreground"
                        >
                            <th
                                scope="col"
                                class="py-2 pr-3 text-left font-medium"
                            >
                                Time
                            </th>
                            <th
                                v-for="day in days"
                                :key="day"
                                scope="col"
                                class="px-2 py-2 text-right font-medium"
                            >
                                {{ day.slice(0, 3) }}
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(hour, h) in hours"
                            :key="hour"
                            class="border-b border-border/60"
                        >
                            <th
                                scope="row"
                                class="py-1.5 pr-3 text-left font-normal whitespace-nowrap"
                            >
                                {{ hour }} to {{ until(h) }}
                            </th>
                            <td
                                v-for="(day, d) in days"
                                :key="day"
                                class="px-2 py-1.5 text-right"
                            >
                                {{ count(values[d]?.[h] ?? 0) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </details>
    </figure>
</template>
