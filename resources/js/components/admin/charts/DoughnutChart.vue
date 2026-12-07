<script setup lang="ts">
/*
 * A ring split into parts that make up a whole, such as phones, computers and
 * tablets. Every part's name, share and number is written beside the ring, so
 * colour is never the only way to tell the parts apart. Pointing at a part
 * (or its line in the list) shows its share in the middle.
 */
import { computed, ref } from 'vue';
import type { Unit } from '@/lib/chart';
import { formatValue, slotVar } from '@/lib/chart';

export type RingPart = {
    key: string;
    label: string;
    value: number;
    slot: number;
};

const props = withDefaults(
    defineProps<{
        title: string;
        parts: RingPart[];
        unit?: Unit;
        /** The word under the total in the middle, such as "visits". */
        totalLabel?: string;
        summary?: string | null;
    }>(),
    { unit: 'count', totalLabel: '', summary: null },
);

const size = 180;
const stroke = 26;
const radius = (size - stroke - 8) / 2;
const circumference = 2 * Math.PI * radius;
/** A gap in the card colour between parts. */
const gap = 3;

const active = ref<string | null>(null);
const total = computed(() =>
    props.parts.reduce((sum, p) => sum + Math.max(0, p.value), 0),
);

const arcs = computed(() => {
    const shown = props.parts.filter((p) => p.value > 0);
    const space = shown.length > 1 ? gap : 0;
    let offset = 0;

    return shown.map((p) => {
        const length = total.value
            ? (p.value / total.value) * circumference
            : 0;
        const arc = {
            ...p,
            dash: Math.max(0.5, length - space),
            offset,
            share: total.value ? (p.value / total.value) * 100 : 0,
        };
        offset += length;

        return arc;
    });
});

const share = (value: number) =>
    total.value ? Math.round((value / total.value) * 100) : 0;

const centre = computed(() => {
    const part = arcs.value.find((a) => a.key === active.value);

    return part
        ? { value: `${Math.round(part.share)}%`, label: part.label }
        : {
              value: formatValue(total.value, props.unit),
              label: props.totalLabel,
          };
});

const described = computed(
    () =>
        `${props.title}: ${props.parts.map((p) => `${p.label} ${share(p.value)}%`).join(', ')}.`,
);
</script>

<template>
    <figure class="flex flex-col items-center gap-6 sm:flex-row">
        <div class="relative size-44 shrink-0">
            <svg
                :viewBox="`0 0 ${size} ${size}`"
                class="size-full -rotate-90"
                role="img"
                :aria-label="described"
            >
                <circle
                    :cx="size / 2"
                    :cy="size / 2"
                    :r="radius"
                    fill="none"
                    stroke="var(--muted)"
                    :stroke-width="stroke"
                />
                <circle
                    v-for="arc in arcs"
                    :key="arc.key"
                    :cx="size / 2"
                    :cy="size / 2"
                    :r="radius"
                    fill="none"
                    :stroke="slotVar(arc.slot)"
                    :stroke-width="active === arc.key ? stroke + 6 : stroke"
                    :stroke-dasharray="`${arc.dash} ${circumference - arc.dash}`"
                    :stroke-dashoffset="-arc.offset"
                    class="cursor-default transition-[stroke-width] duration-150 motion-reduce:transition-none"
                    @pointerenter="active = arc.key"
                    @pointerleave="active = null"
                />
            </svg>
            <p
                class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center"
                aria-hidden="true"
            >
                <span class="tabular text-2xl font-semibold">{{
                    centre.value
                }}</span>
                <span
                    class="max-w-24 text-sm leading-snug text-muted-foreground"
                    >{{ centre.label }}</span
                >
            </p>
        </div>

        <div class="w-full min-w-0">
            <ul class="divide-y divide-border/70">
                <li
                    v-for="part in parts"
                    :key="part.key"
                    class="flex items-start gap-3 py-2"
                    @pointerenter="active = part.key"
                    @pointerleave="active = null"
                >
                    <span
                        class="mt-1.5 size-3 shrink-0 rounded-[3px]"
                        :style="{ background: slotVar(part.slot) }"
                        aria-hidden="true"
                    />
                    <span class="min-w-0 flex-1">
                        <span class="block font-medium">{{ part.label }}</span>
                        <span
                            class="tabular block text-sm text-muted-foreground"
                            >{{ formatValue(part.value, unit)
                            }}{{ totalLabel ? ` ${totalLabel}` : '' }}</span
                        >
                    </span>
                    <span class="tabular font-semibold"
                        >{{ share(part.value) }}%</span
                    >
                </li>
            </ul>
            <figcaption v-if="summary" class="mt-3 text-muted-foreground">
                {{ summary }}
            </figcaption>
        </div>
    </figure>
</template>
