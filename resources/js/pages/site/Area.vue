<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { TrainFront } from '@lucide/vue';
import { computed, ref } from 'vue';
import Prose from '@/components/Prose.vue';
import ReadAloudButton from '@/components/ReadAloudButton.vue';
import HeroArt from '@/components/site/HeroArt.vue';
import LeafletMap from '@/components/site/LeafletMap.vue';
import PlaceList from '@/components/site/PlaceList.vue';
import PropertyCard from '@/components/site/PropertyCard.vue';
import SectionTitle from '@/components/site/SectionTitle.vue';
import type { AreaSummary, Place, PropertyCard as Card } from '@/types';

const props = defineProps<{
    area: AreaSummary & {
        sections: { heading: string; body: string }[];
        facts: { label: string; value: string }[];
        transport: { name: string; detail: string }[];
        regionName: string;
        regionUrl: string | null;
    };
    places: Place[];
    homes: Card[];
}>();

const focused = ref<number | null>(null);
const leafy = computed(() => props.area.region === 'surrey');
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
    <Head :title="`Living in ${area.name}`" />

    <section
        :class="leafy ? 'leaf-band' : 'dye-band'"
        class="overflow-hidden"
        aria-labelledby="area-title"
    >
        <div
            class="relative z-10 mx-auto max-w-7xl px-4 pt-12 pb-44 sm:px-6 sm:pt-16 sm:pb-56 lg:px-8"
        >
            <Link
                v-if="area.regionUrl"
                :href="area.regionUrl"
                class="text-white/80 underline-offset-4 hover:text-white hover:underline"
                >{{ area.regionName }}</Link
            >
            <h1
                id="area-title"
                class="mt-2 font-display text-[2.9rem] leading-[1.03] font-medium tracking-tight sm:text-[4.25rem]"
            >
                Living in {{ area.name }}
            </h1>
            <p
                v-if="area.tagline"
                class="mt-5 max-w-2xl text-xl leading-relaxed text-white/90"
            >
                {{ area.tagline }}
            </p>
        </div>
        <div
            class="absolute inset-x-0 bottom-0 h-36 sm:h-52 lg:h-60"
            aria-hidden="true"
        >
            <HeroArt :scene="area.hero ?? (leafy ? 'leafy' : 'battersea')" />
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div
            class="grid gap-12 pt-14 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-16"
        >
            <div class="min-w-0">
                <div class="text-xl leading-relaxed">
                    <Prose :text="area.intro" />
                </div>

                <article
                    v-for="(section, index) in area.sections"
                    :key="section.heading"
                    :aria-labelledby="`section-${index}`"
                    class="mt-14"
                >
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <SectionTitle :id="`section-${index}`">{{
                            section.heading
                        }}</SectionTitle>
                        <ReadAloudButton
                            :text="`${section.heading}. ${section.body}`"
                            compact
                        />
                    </div>
                    <div class="mt-4 text-lg">
                        <Prose :text="section.body" />
                    </div>
                </article>
            </div>

            <aside
                class="space-y-10 lg:sticky lg:top-24 lg:self-start"
                aria-label="Quick facts"
            >
                <div
                    v-if="area.facts.length"
                    class="rounded-2xl border border-border bg-card p-6"
                >
                    <h2 class="text-lg font-semibold">At a glance</h2>
                    <dl class="mt-3 divide-y divide-border">
                        <div
                            v-for="fact in area.facts"
                            :key="fact.label"
                            class="py-3"
                        >
                            <dt class="text-sm text-muted-foreground">
                                {{ fact.label }}
                            </dt>
                            <dd class="font-medium">{{ fact.value }}</dd>
                        </div>
                    </dl>
                </div>
                <div
                    v-if="area.transport.length"
                    class="rounded-2xl border border-border bg-card p-6"
                >
                    <h2 class="text-lg font-semibold">Stations and buses</h2>
                    <ul class="mt-3 space-y-3">
                        <li
                            v-for="stop in area.transport"
                            :key="stop.name"
                            class="flex gap-3"
                        >
                            <TrainFront
                                class="mt-1 size-5 shrink-0 text-tyrian-500"
                                aria-hidden="true"
                            />
                            <span>
                                <span class="block font-medium">{{
                                    stop.name
                                }}</span>
                                <span
                                    class="block text-sm text-muted-foreground"
                                    >{{ stop.detail }}</span
                                >
                            </span>
                        </li>
                    </ul>
                </div>
            </aside>
        </div>

        <section
            v-if="area.lat !== null && area.lng !== null"
            aria-labelledby="map-title"
            class="pt-20"
        >
            <SectionTitle id="map-title">Places nearby</SectionTitle>
            <div class="mt-6">
                <LeafletMap
                    :lat="area.lat"
                    :lng="area.lng"
                    :zoom="area.zoom ?? 14"
                    :label="area.name"
                    :mark-home="false"
                    :homes="mapHomes"
                    :places="places"
                    :highlight="focused"
                />
            </div>
            <div v-if="places.length" class="mt-10">
                <PlaceList :places="places" @focus="(id) => (focused = id)" />
            </div>
        </section>

        <section
            v-if="homes.length"
            aria-labelledby="homes-title"
            class="pt-20"
        >
            <SectionTitle id="homes-title"
                >Our homes in {{ area.name }}</SectionTitle
            >
            <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <li v-for="home in homes" :key="home.id" class="flex">
                    <PropertyCard :home="home" class="w-full" />
                </li>
            </ul>
        </section>
    </div>
</template>
