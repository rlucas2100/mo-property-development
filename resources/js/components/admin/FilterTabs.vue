<script setup lang="ts">
/* A row of quick filters ("New", "Open", "All") that keeps the other filters. */
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { Query } from '@/lib/url';
import { currentPath, withQuery } from '@/lib/url';

const props = withDefaults(
    defineProps<{
        options: {
            value: string | null;
            label: string;
            count?: number | null;
        }[];
        current: string | null | undefined;
        param: string;
        label: string;
        query?: Query;
    }>(),
    { query: () => ({}) },
);
const page = usePage();
const base = computed(() => currentPath(page.url));

function href(value: string | null): string {
    return withQuery(base.value, { ...props.query, [props.param]: value });
}
</script>

<template>
    <nav :aria-label="label" class="-mx-1 overflow-x-auto pb-1">
        <ul class="flex w-max gap-1.5 px-1">
            <li v-for="option in options" :key="String(option.value)">
                <Link
                    :href="href(option.value)"
                    preserve-scroll
                    preserve-state
                    class="inline-flex min-h-10 items-center gap-2 rounded-full border px-4 text-[0.95rem] font-medium whitespace-nowrap transition-colors"
                    :class="
                        (current ?? null) === option.value
                            ? 'border-tyrian-700 bg-tyrian-700 text-white dark:border-tyrian-300 dark:bg-tyrian-300 dark:text-tyrian-950'
                            : 'border-border bg-card hover:border-tyrian-400'
                    "
                    :aria-current="
                        (current ?? null) === option.value ? 'true' : undefined
                    "
                >
                    {{ option.label }}
                    <span
                        v-if="option.count"
                        class="tabular rounded-full bg-black/10 px-2 text-sm dark:bg-white/15"
                        >{{ option.count }}</span
                    >
                </Link>
            </li>
        </ul>
    </nav>
</template>
