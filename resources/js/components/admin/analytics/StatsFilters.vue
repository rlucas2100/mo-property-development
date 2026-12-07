<script setup lang="ts">
/* The dates, the home and the sample figures, in one row above the charts. Every change keeps the others. */
import { Link, router } from '@inertiajs/vue3';
import { CalendarRange } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import FormCheck from '@/components/admin/form/FormCheck.vue';
import { Button } from '@/components/ui/button';
import { today } from '@/lib/format';
import { fieldClass } from '@/lib/ui';
import type { Query } from '@/lib/url';
import { withQuery } from '@/lib/url';
import { index } from '@/routes/admin/analytics';
import type { AnalyticsFilters } from '@/types/analytics';

const props = defineProps<{
    filters: AnalyticsFilters;
    presets: { value: string; label: string }[];
    homes: { id: number; name: string }[];
    hasSample: boolean;
}>();

/* The dates now on screen, and the other filters, so one change keeps the rest. */
const dates = computed<Query>(() =>
    props.filters.range === 'custom'
        ? { range: 'custom', from: props.filters.from, to: props.filters.to }
        : { range: props.filters.range },
);
const others = computed<Query>(() => ({
    property: props.filters.property,
    sample: props.filters.sample ? null : 0,
}));

const href = (range: string) =>
    withQuery(index.url(), { ...others.value, range });

function go(query: Query): void {
    router.get(
        withQuery(index.url(), query),
        {},
        { preserveState: true, preserveScroll: true },
    );
}

const choosing = ref(props.filters.range === 'custom');
const from = ref(props.filters.from);
const to = ref(props.filters.to);

watch(
    () => props.filters,
    (f) => {
        from.value = f.from;
        to.value = f.to;
    },
);

const pill = (active: boolean) => [
    'inline-flex min-h-10 items-center gap-2 rounded-full border px-4 text-[0.95rem] font-medium whitespace-nowrap transition-colors',
    active
        ? 'border-tyrian-700 bg-tyrian-700 text-white dark:border-tyrian-300 dark:bg-tyrian-300 dark:text-tyrian-950'
        : 'border-border bg-card hover:border-tyrian-400',
];
</script>

<template>
    <div class="space-y-4 rounded-2xl border border-border bg-card p-4 sm:px-5">
        <div class="flex flex-wrap items-end gap-x-6 gap-y-4">
            <nav aria-label="Dates to show" class="w-full">
                <ul class="flex flex-wrap gap-1.5">
                    <li
                        v-for="preset in presets.filter(
                            (p) => p.value !== 'custom',
                        )"
                        :key="preset.value"
                    >
                        <Link
                            :href="href(preset.value)"
                            preserve-state
                            preserve-scroll
                            :class="pill(filters.range === preset.value)"
                            :aria-current="
                                filters.range === preset.value
                                    ? 'true'
                                    : undefined
                            "
                        >
                            {{ preset.label }}
                        </Link>
                    </li>
                    <li>
                        <button
                            type="button"
                            :class="pill(filters.range === 'custom')"
                            :aria-expanded="choosing"
                            aria-controls="choose-dates"
                            @click="choosing = !choosing"
                        >
                            <CalendarRange class="size-4" aria-hidden="true" />
                            Choose dates
                        </button>
                    </li>
                </ul>
            </nav>

            <label class="block w-full sm:w-64">
                <span class="mb-1.5 block text-sm font-medium">Home</span>
                <select
                    :value="filters.property ?? ''"
                    :class="fieldClass"
                    @change="
                        go({
                            ...dates,
                            sample: others.sample,
                            property:
                                ($event.target as HTMLSelectElement).value ||
                                null,
                        })
                    "
                >
                    <option value="">All homes</option>
                    <option
                        v-for="home in homes"
                        :key="home.id"
                        :value="home.id"
                    >
                        {{ home.name }}
                    </option>
                </select>
            </label>

            <FormCheck
                v-if="hasSample"
                :model-value="filters.sample"
                label="Include made-up sample figures"
                @update:model-value="
                    (on) =>
                        go({
                            ...dates,
                            property: filters.property,
                            sample: on ? null : 0,
                        })
                "
            />
        </div>

        <form
            v-if="choosing"
            id="choose-dates"
            class="flex flex-wrap items-end gap-3 border-t border-border pt-4"
            @submit.prevent="go({ ...others, range: 'custom', from, to })"
        >
            <label class="block">
                <span class="mb-1.5 block text-sm font-medium">From</span>
                <input
                    v-model="from"
                    type="date"
                    required
                    :max="to"
                    :class="fieldClass"
                />
            </label>
            <label class="block">
                <span class="mb-1.5 block text-sm font-medium">To</span>
                <input
                    v-model="to"
                    type="date"
                    required
                    :min="from"
                    :max="today()"
                    :class="fieldClass"
                />
            </label>
            <Button type="submit" class="min-h-11">Show these dates</Button>
        </form>
    </div>
</template>
