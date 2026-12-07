<script setup lang="ts">
/* The steps from an enquiry to a tenancy (or a booking), with how many made it to each one. */
import { computed } from 'vue';
import { slotVar } from '@/lib/chart';
import { count } from '@/lib/format';
import type { FunnelStep } from '@/types/analytics';

const props = withDefaults(
    defineProps<{ steps: FunnelStep[]; slot?: number }>(),
    { slot: 1 },
);

const first = computed(() => props.steps[0]?.count ?? 0);
const width = (n: number) =>
    first.value > 0 ? Math.max(n > 0 ? 2 : 0, (n / first.value) * 100) : 0;
</script>

<template>
    <ol class="space-y-4">
        <li v-for="(step, i) in steps" :key="step.stage">
            <div class="flex items-baseline justify-between gap-3">
                <span class="font-medium">{{ step.label }}</span>
                <span class="tabular text-lg font-semibold">{{
                    count(step.count)
                }}</span>
            </div>
            <div
                class="mt-1.5 h-3 overflow-hidden rounded-full"
                :style="{
                    background: `color-mix(in oklab, ${slotVar(slot)} 14%, transparent)`,
                }"
                aria-hidden="true"
            >
                <div
                    class="h-full rounded-full"
                    :style="{
                        width: `${width(step.count)}%`,
                        background: slotVar(slot),
                    }"
                />
            </div>
            <p v-if="i > 0" class="mt-1 text-sm text-muted-foreground">
                <template v-if="step.rate !== null"
                    >{{ Math.round(step.rate) }}% of the step before</template
                >
                <template v-else>None at the step before</template>
            </p>
        </li>
    </ol>
</template>
