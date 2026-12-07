<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import Prose from '@/components/Prose.vue';
import ReadAloudButton from '@/components/ReadAloudButton.vue';
import HeroArt from '@/components/site/HeroArt.vue';
import LeafletMap from '@/components/site/LeafletMap.vue';
import PropertyCard from '@/components/site/PropertyCard.vue';
import SectionTitle from '@/components/site/SectionTitle.vue';
import type { AreaSummary, Place, PropertyCard as Card } from '@/types';

const props = defineProps<{
    region: {
        key: 'london' | 'surrey';
        name: string;
        heading: string;
        tagline: string;
        intro: string;
        hero: string;
    };
    areas: (AreaSummary & { highlights: Place[] })[];
    homes: Card[];
    places: Place[];
    otherRegion: { key: string; name: string; url: string };
}>();

const leafy = computed(() => props.region.key === 'surrey');
const centre = computed(() => {
    const first = props.areas.find((area) => area.lat !== null);

    return first
        ? { lat: first.lat!, lng: first.lng!, zoom: first.zoom ?? 13 }
        : null;
});
const mapHomes = computed(() =>
    props.homes.map((home) => ({
        lat: home.lat,
        lng: home.lng,
        name: home.name,
        url: home.url,
    })),
);
</script>

<template>
    <Head :title="region.heading" />

    <section
        :class="leafy ? 'leaf-band' : 'dye-band'"
        class="overflow-hidden"
        aria-labelledby="region-title"
    >
        <div
            class="relative z-10 mx-auto max-w-7xl px-4 pt-16 pb-48 sm:px-6 sm:pt-20 sm:pb-60 lg:px-8"
        >
            <h1
                id="region-title"
                class="font-display text-[3rem] leading-[1.02] font-medium tracking-tight sm:text-[4.5rem]"
            >
                {{ region.heading }}
            </h1>
            <p class="mt-5 max-w-2xl text-xl leading-relaxed text-white/90">
                {{ region.tagline }}
            </p>
        </div>
        <div
            class="absolute inset-x-0 bottom-0 h-40 sm:h-56 lg:h-64"
            aria-hidden="true"
        >
            <HeroArt :scene="region.hero" />
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <section class="pt-14" aria-label="About the area">
            <div class="flex max-w-3xl flex-col gap-4">
                <div class="text-xl leading-relaxed">
                    <Prose :text="region.intro" />
                </div>
                <div>
                    <ReadAloudButton
                        :text="`${region.heading}. ${region.intro}`"
                    />
                </div>
            </div>
        </section>

        <section
            v-if="homes.length"
            aria-labelledby="homes-title"
            class="pt-20"
        >
            <SectionTitle id="homes-title"
                >Our homes in {{ region.name }}</SectionTitle
            >
            <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <li v-for="home in homes" :key="home.id" class="flex">
                    <PropertyCard :home="home" class="w-full" />
                </li>
            </ul>
        </section>

        <section
            v-for="area in areas"
            :key="area.id"
            :aria-labelledby="`area-${area.id}`"
            class="pt-20"
        >
            <div class="grid gap-8 lg:grid-cols-[2fr_3fr] lg:gap-14">
                <div>
                    <SectionTitle :id="`area-${area.id}`">{{
                        area.name
                    }}</SectionTitle>
                    <p class="mt-3 text-lg text-muted-foreground">
                        {{ area.tagline }}
                    </p>
                    <Link
                        :href="area.url"
                        class="mt-5 inline-flex min-h-11 items-center rounded-lg border border-border bg-card px-4 font-medium hover:border-tyrian-400"
                        >Living in {{ area.name }}</Link
                    >
                </div>
                <ul
                    v-if="area.highlights.length"
                    class="grid content-start gap-x-8 sm:grid-cols-2"
                    :aria-label="`Highlights near ${area.name}`"
                >
                    <li
                        v-for="place in area.highlights"
                        :key="place.id"
                        class="border-b border-border py-3"
                    >
                        <span class="block font-medium">{{ place.name }}</span>
                        <span class="block text-sm text-muted-foreground">
                            {{ place.categoryLabel
                            }}<template v-if="place.walk && place.walk <= 30"
                                >, {{ place.walk }} min walk</template
                            ><template v-else-if="place.distance"
                                >, {{ place.distance }}</template
                            >
                        </span>
                    </li>
                </ul>
            </div>
        </section>

        <section v-if="centre" aria-labelledby="map-title" class="pt-20">
            <SectionTitle id="map-title">On the map</SectionTitle>
            <p class="mt-2 text-muted-foreground">
                Our homes and the places people love nearby.
            </p>
            <div class="mt-6">
                <LeafletMap
                    :lat="centre.lat"
                    :lng="centre.lng"
                    :zoom="centre.zoom"
                    :label="region.name"
                    :mark-home="false"
                    :homes="mapHomes"
                    :places="places"
                />
            </div>
        </section>

        <p class="pt-16 text-lg">
            Looking for somewhere else?
            <Link
                :href="otherRegion.url"
                class="font-semibold text-tyrian-600 underline underline-offset-4 dark:text-tyrian-300"
                >See our homes in {{ otherRegion.name }}</Link
            >
        </p>
    </div>
</template>
