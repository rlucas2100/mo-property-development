<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { House } from '@lucide/vue';
import { computed } from 'vue';
import FilterTabs from '@/components/admin/FilterTabs.vue';
import LeafletMap from '@/components/site/LeafletMap.vue';
import PropertyCard from '@/components/site/PropertyCard.vue';
import { index as homesIndex } from '@/routes/properties';
import type { PropertyCard as Card } from '@/types';

const props = defineProps<{
    homes: Card[];
    filters: {
        region: 'london' | 'surrey' | null;
        type: 'rooms' | 'whole' | 'short_stay' | null;
    };
    mode: 'all' | 'short_stays';
}>();

const shortStays = computed(() => props.mode === 'short_stays');
const title = computed(() =>
    shortStays.value ? 'Short stays' : 'Homes and rooms',
);
const intro = computed(() =>
    shortStays.value
        ? 'Book a whole home for a few nights, a weekend away or a longer break. Pick your dates and we will confirm within a day. The flats can also be rented by the month.'
        : 'Rooms in shared flats and houses, whole flats and family houses, and homes for short stays in Clapham Junction and the Surrey Hills. Every home is privately owned and looked after by us, not an agency.',
);
const mapped = computed(() =>
    props.homes.filter((home) => home.lat !== null && home.lng !== null),
);
const centre = computed(() => {
    const list = mapped.value;

    return {
        lat:
            list.reduce((sum, home) => sum + (home.lat ?? 0), 0) /
            (list.length || 1),
        lng:
            list.reduce((sum, home) => sum + (home.lng ?? 0), 0) /
            (list.length || 1),
    };
});
</script>

<template>
    <Head :title="title" />

    <div class="mx-auto max-w-7xl px-4 pt-12 sm:px-6 lg:px-8 lg:pt-16">
        <h1
            class="font-display text-[2.75rem] leading-tight font-semibold text-tyrian-800 sm:text-[3.5rem] dark:text-white"
        >
            {{ title }}
        </h1>
        <p class="mt-3 max-w-2xl text-lg text-muted-foreground">{{ intro }}</p>

        <div
            v-if="!shortStays"
            class="mt-8 flex flex-col gap-3 lg:flex-row lg:items-center lg:gap-6"
        >
            <FilterTabs
                label="Where"
                param="region"
                :current="filters.region"
                :query="{ type: filters.type }"
                :options="[
                    { value: null, label: 'Everywhere' },
                    { value: 'london', label: 'London' },
                    { value: 'surrey', label: 'Surrey' },
                ]"
            />
            <FilterTabs
                label="Kind of home"
                param="type"
                :current="filters.type"
                :query="{ region: filters.region }"
                :options="[
                    { value: null, label: 'All kinds' },
                    { value: 'rooms', label: 'Rooms' },
                    { value: 'whole', label: 'Whole homes' },
                    { value: 'short_stay', label: 'Short stays' },
                ]"
            />
        </div>

        <p class="sr-only" aria-live="polite">
            {{ homes.length }} {{ homes.length === 1 ? 'home' : 'homes' }} shown
        </p>

        <ul
            v-if="homes.length"
            class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3"
        >
            <li v-for="home in homes" :key="home.id" class="flex">
                <PropertyCard :home="home" heading-level="h2" class="w-full" />
            </li>
        </ul>
        <div
            v-else
            class="mt-10 flex flex-col items-start gap-3 rounded-2xl border border-dashed border-border p-10"
        >
            <House class="size-8 text-tyrian-400" aria-hidden="true" />
            <h2 class="text-xl font-semibold">No homes match those choices</h2>
            <p class="text-muted-foreground">
                Try a different place or kind of home, or
                <Link
                    :href="homesIndex.url()"
                    class="font-medium text-tyrian-600 underline underline-offset-4 dark:text-tyrian-300"
                    >see every home</Link
                >.
            </p>
        </div>

        <section v-if="mapped.length" aria-labelledby="map-title" class="mt-20">
            <h2
                id="map-title"
                class="font-display text-3xl font-semibold text-tyrian-800 dark:text-white"
            >
                Where they are
            </h2>
            <p class="mt-2 text-muted-foreground">
                Pins show the street, not the front door.
            </p>
            <div class="mt-6">
                <LeafletMap
                    :lat="centre.lat"
                    :lng="centre.lng"
                    :zoom="10"
                    label="our homes"
                    :mark-home="false"
                    :homes="
                        mapped.map((home) => ({
                            lat: home.lat,
                            lng: home.lng,
                            name: home.name,
                            url: home.url,
                        }))
                    "
                />
            </div>
        </section>
    </div>
</template>
