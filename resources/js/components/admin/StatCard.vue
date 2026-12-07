<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Minus, TrendingDown, TrendingUp } from '@lucide/vue';
import { computed } from 'vue';
import { count } from '@/lib/format';

const props = withDefaults(
    defineProps<{
        label: string;
        value: string | number;
        hint?: string | null;
        change?: number | null;
        goodWhen?: 'up' | 'down' | 'either';
        comparedWith?: string | null;
        href?: string | null;
        tone?: 'default' | 'alert';
    }>(),
    {
        hint: null,
        change: null,
        goodWhen: 'up',
        comparedWith: null,
        href: null,
        tone: 'default',
    },
);

const trend = computed(() => {
    if (props.change === null || props.change === undefined) {
        return null;
    }

    const rounded = Math.round(props.change);
    const direction = rounded > 0 ? 'up' : rounded < 0 ? 'down' : 'flat';
    const good =
        direction === 'flat' || props.goodWhen === 'either'
            ? null
            : direction === props.goodWhen;
    const words =
        direction === 'flat'
            ? 'No change'
            : `${direction === 'up' ? 'Up' : 'Down'} ${count(Math.abs(rounded))}%`;

    return {
        direction,
        text: props.comparedWith ? `${words} on ${props.comparedWith}` : words,
        class:
            good === null
                ? 'text-muted-foreground'
                : good
                  ? 'text-good'
                  : 'text-bad',
    };
});
</script>

<template>
    <component
        :is="href ? Link : 'div'"
        :href="href ?? undefined"
        class="flex flex-col rounded-xl border bg-card p-5"
        :class="[
            tone === 'alert' ? 'border-bad/40 bg-bad-soft/40' : 'border-border',
            href ? 'transition-colors hover:border-tyrian-400' : '',
        ]"
    >
        <span class="text-[0.95rem] font-medium text-muted-foreground">{{
            label
        }}</span>
        <span
            class="mt-2 text-[1.9rem] leading-tight font-semibold tracking-tight text-tyrian-800 dark:text-white"
            >{{ value }}</span
        >
        <span
            v-if="trend"
            class="mt-2.5 inline-flex items-center gap-1.5 text-sm font-medium"
            :class="trend.class"
        >
            <TrendingUp
                v-if="trend.direction === 'up'"
                class="size-4"
                aria-hidden="true"
            />
            <TrendingDown
                v-else-if="trend.direction === 'down'"
                class="size-4"
                aria-hidden="true"
            />
            <Minus v-else class="size-4" aria-hidden="true" />
            {{ trend.text }}
        </span>
        <span v-if="hint" class="mt-1.5 text-sm text-muted-foreground">{{
            hint
        }}</span>
    </component>
</template>
