<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { Unit } from '@/lib/chart';
import { formatValue, slotVar } from '@/lib/chart';

export type MeterItem = {
    key: string | number;
    label: string;
    value: number;
    hint?: string | null;
    href?: string | null;
};

const props = withDefaults(
    defineProps<{
        items: MeterItem[];
        unit?: Unit;
        /** The value a full bar stands for. Defaults to the largest value. */
        max?: number | null;
        slot?: number;
        /** Shown when there is nothing to list. */
        empty?: string;
    }>(),
    {
        unit: 'count',
        max: null,
        slot: 1,
        empty: 'Nothing to show for these dates.',
    },
);

const top = computed(
    () => props.max ?? Math.max(0, ...props.items.map((item) => item.value)),
);
const width = (value: number) =>
    top.value > 0
        ? Math.max(value > 0 ? 1.5 : 0, (value / top.value) * 100)
        : 0;
</script>

<template>
    <ul v-if="items.length" class="space-y-3.5">
        <li
            v-for="item in items"
            :key="item.key"
            class="grid grid-cols-[1fr_auto] items-center gap-x-4 gap-y-1.5 sm:grid-cols-[minmax(0,15rem)_1fr_auto]"
        >
            <span class="min-w-0">
                <Link
                    v-if="item.href"
                    :href="item.href"
                    class="font-medium underline-offset-4 hover:underline"
                >
                    {{ item.label }}
                </Link>
                <span v-else class="font-medium">{{ item.label }}</span>
                <span
                    v-if="item.hint"
                    class="block text-sm text-muted-foreground"
                    >{{ item.hint }}</span
                >
            </span>
            <span
                class="col-span-2 row-start-2 h-2 overflow-hidden rounded-full sm:col-span-1 sm:row-start-auto"
                :style="{
                    background: `color-mix(in oklab, ${slotVar(slot)} 14%, transparent)`,
                }"
                aria-hidden="true"
            >
                <span
                    class="block h-full rounded-full"
                    :style="{
                        width: `${width(item.value)}%`,
                        background: slotVar(slot),
                    }"
                />
            </span>
            <span
                class="tabular text-right font-semibold sm:col-start-3 sm:row-start-1"
            >
                {{ formatValue(item.value, unit) }}
            </span>
        </li>
    </ul>
    <p v-else class="text-muted-foreground">{{ empty }}</p>
</template>
