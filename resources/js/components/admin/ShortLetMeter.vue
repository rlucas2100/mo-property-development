<script setup lang="ts">
/* London's 90-night limit for short lets without planning permission, for one home. */
import { computed } from 'vue';

const props = defineProps<{
    name: string;
    limit: {
        applies: boolean;
        nights: number;
        limit: number;
        left: number;
        level: 'none' | 'fine' | 'close' | 'over';
    };
}>();

const share = computed(() =>
    Math.min(100, (props.limit.nights / props.limit.limit) * 100),
);
const colour = computed(() =>
    props.limit.level === 'over'
        ? 'var(--color-bad)'
        : props.limit.level === 'close'
          ? 'var(--color-warn)'
          : 'var(--chart-1)',
);
</script>

<template>
    <div class="rounded-xl border border-border bg-card p-4">
        <p class="font-semibold">{{ name }}</p>
        <template v-if="limit.applies">
            <p class="mt-1 text-muted-foreground">
                <span class="tabular font-semibold text-foreground">{{
                    limit.nights
                }}</span>
                of {{ limit.limit }} nights this year.
                <span
                    :class="
                        limit.level === 'over'
                            ? 'font-medium text-bad'
                            : limit.level === 'close'
                              ? 'font-medium text-warn'
                              : ''
                    "
                >
                    {{ limit.left > 0 ? `${limit.left} left.` : 'None left.' }}
                </span>
            </p>
            <div
                class="mt-3 h-2.5 overflow-hidden rounded-full"
                style="
                    background: color-mix(
                        in oklab,
                        var(--chart-1) 14%,
                        transparent
                    );
                "
                role="meter"
                :aria-valuenow="limit.nights"
                aria-valuemin="0"
                :aria-valuemax="limit.limit"
                :aria-label="`${name}: nights let this year`"
            >
                <div
                    class="h-full rounded-full"
                    :style="{ width: `${share}%`, background: colour }"
                />
            </div>
        </template>
        <p v-else class="mt-1 text-muted-foreground">
            The 90-night limit doesn't apply here.
        </p>
    </div>
</template>
