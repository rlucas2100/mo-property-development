<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Check, MapPin, TrainFront } from '@lucide/vue';
import { computed, ref } from 'vue';
import Prose from '@/components/Prose.vue';
import ReadAloudButton from '@/components/ReadAloudButton.vue';
import EnquireCard from '@/components/site/EnquireCard.vue';
import FactList from '@/components/site/FactList.vue';
import Gallery from '@/components/site/Gallery.vue';
import LeafletMap from '@/components/site/LeafletMap.vue';
import MapLinks from '@/components/site/MapLinks.vue';
import PlaceList from '@/components/site/PlaceList.vue';
import PropertyCard from '@/components/site/PropertyCard.vue';
import RoomCard from '@/components/site/RoomCard.vue';
import SectionTitle from '@/components/site/SectionTitle.vue';
import TourEmbed from '@/components/site/TourEmbed.vue';
import { money } from '@/lib/format';
import { home as homeRoute } from '@/routes';
import { create as enquire } from '@/routes/enquiries';
import { index as homesIndex } from '@/routes/properties';
import type {
    AreaSummary,
    Image,
    MapInfo,
    Place,
    PropertyCard as Card,
    RoomCard as Room,
} from '@/types';

type Detail = Card & {
    description: string | null;
    building: string | null;
    receptions: number | null;
    floorArea: number | null;
    floorLevel: string | null;
    hasLift: boolean | null;
    outdoorSpace: string | null;
    furnished: string | null;
    billsNote: string | null;
    council: string | null;
    councilTaxBand: string | null;
    epcRating: string | null;
    minNights: number | null;
    allFeatures: string[];
    houseRules: string[];
    virtualTour: string | null;
    video: string | null;
    deposit: number | null;
    draft: boolean;
};

const props = defineProps<{
    home: Detail;
    photos: Image[];
    rooms: Room[];
    area:
        | (AreaSummary & { transport: { name: string; detail: string }[] })
        | null;
    places: Place[];
    map: MapInfo | null;
    similar: Card[];
}>();

const focused = ref<number | null>(null);
const shortStay = computed(() => props.home.letType === 'short_stay');
const enquireUrl = (type: string) =>
    enquire.url({ query: { type, home: props.home.slug } });

const primary = computed(() =>
    shortStay.value
        ? { label: 'Check dates and book', href: enquireUrl('short_stay') }
        : { label: 'Book a viewing', href: enquireUrl('viewing') },
);
const secondary = computed(() =>
    shortStay.value
        ? null
        : { label: 'Ask a question', href: enquireUrl('rent') },
);
const facts = computed(() => [
    { label: 'Type of home', value: props.home.propertyType },
    { label: 'Building', value: props.home.building },
    { label: 'Bedrooms', value: props.home.bedrooms },
    { label: 'Bathrooms', value: props.home.bathrooms },
    {
        label: 'Living rooms',
        value: props.home.receptions === 0 ? 'None' : props.home.receptions,
    },
    { label: 'Sleeps', value: props.home.maxGuests },
    {
        label: 'Floor area',
        value: props.home.floorArea
            ? `About ${props.home.floorArea} square metres`
            : null,
    },
    { label: 'Floor', value: props.home.floorLevel },
    {
        label: 'Lift',
        value:
            props.home.hasLift === null
                ? null
                : props.home.hasLift
                  ? 'Yes'
                  : 'No',
    },
    { label: 'Outside space', value: props.home.outdoorSpace },
    { label: 'Furniture', value: props.home.furnished },
    { label: 'Council', value: props.home.council },
    { label: 'Council tax band', value: props.home.councilTaxBand },
    { label: 'Energy rating (EPC)', value: props.home.epcRating },
    {
        label: 'Shortest stay',
        value: props.home.minNights ? `${props.home.minNights} nights` : null,
    },
    {
        label: 'Deposit',
        value: props.home.deposit
            ? `${money(props.home.deposit)} (5 weeks' rent)`
            : null,
    },
]);
const readText = computed(() =>
    [props.home.name, props.home.headline, props.home.description]
        .filter(Boolean)
        .join('. '),
);
</script>

<template>
    <Head :title="home.name" />

    <div class="mx-auto max-w-7xl px-4 pt-8 sm:px-6 lg:px-8">
        <nav aria-label="You are here" class="text-sm text-muted-foreground">
            <ol class="flex flex-wrap items-center gap-2">
                <li>
                    <Link :href="homeRoute.url()" class="hover:underline"
                        >Home</Link
                    >
                </li>
                <li aria-hidden="true">/</li>
                <li>
                    <Link :href="homesIndex.url()" class="hover:underline"
                        >Homes</Link
                    >
                </li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="font-medium text-foreground">
                    {{ home.name }}
                </li>
            </ol>
        </nav>

        <p
            v-if="home.draft"
            class="mt-4 rounded-xl bg-warn-soft px-4 py-3 font-medium text-warn"
            role="status"
        >
            Draft: only signed-in staff can see this page.
        </p>

        <header class="mt-6 max-w-4xl">
            <p
                v-if="home.area || home.locationLabel"
                class="flex items-center gap-1.5 text-muted-foreground"
            >
                <MapPin class="size-4 text-gold-600" aria-hidden="true" />
                <Link
                    v-if="home.area"
                    :href="home.area.url"
                    class="hover:underline"
                    >{{ home.locationLabel ?? home.area.name }}</Link
                >
                <span v-else>{{ home.locationLabel }}</span>
            </p>
            <h1
                class="mt-1 font-display text-[2.75rem] leading-[1.05] font-semibold text-tyrian-800 sm:text-[3.75rem] dark:text-white"
            >
                {{ home.name }}
            </h1>
            <p v-if="home.headline" class="mt-3 text-xl text-muted-foreground">
                {{ home.headline }}
            </p>
        </header>

        <div class="mt-8">
            <Gallery :photos="photos" :name="home.name" :art="home.art" />
        </div>

        <div
            class="mt-12 grid gap-12 lg:grid-cols-[minmax(0,1fr)_22rem] lg:gap-16"
        >
            <div class="min-w-0 space-y-16">
                <section aria-labelledby="about-title">
                    <div
                        class="flex flex-wrap items-center justify-between gap-3"
                    >
                        <SectionTitle id="about-title"
                            >About this home</SectionTitle
                        >
                        <ReadAloudButton :text="readText" />
                    </div>
                    <div class="mt-4 text-lg">
                        <Prose :text="home.description ?? home.summary" />
                    </div>
                    <div class="mt-8">
                        <FactList :facts="facts" />
                    </div>
                    <p v-if="home.billsNote" class="mt-4">
                        <strong>{{
                            home.billsIncluded
                                ? 'Included in the rent:'
                                : 'Bills:'
                        }}</strong>
                        {{ home.billsNote }}
                    </p>
                </section>

                <section v-if="rooms.length" aria-labelledby="rooms-title">
                    <SectionTitle id="rooms-title">The rooms</SectionTitle>
                    <ul class="mt-6 grid gap-4">
                        <li v-for="room in rooms" :key="room.id">
                            <RoomCard :room="room" :art="home.art" />
                        </li>
                    </ul>
                </section>

                <section
                    v-if="home.allFeatures.length"
                    aria-labelledby="features-title"
                >
                    <SectionTitle id="features-title"
                        >What's included</SectionTitle
                    >
                    <ul class="mt-6 grid gap-x-8 gap-y-3 sm:grid-cols-2">
                        <li
                            v-for="feature in home.allFeatures"
                            :key="feature"
                            class="flex items-start gap-3"
                        >
                            <Check
                                class="mt-1 size-5 shrink-0 text-good"
                                aria-hidden="true"
                            />
                            {{ feature }}
                        </li>
                    </ul>
                </section>

                <section
                    v-if="home.virtualTour || home.video"
                    aria-labelledby="tour-title"
                >
                    <SectionTitle id="tour-title">Look around</SectionTitle>
                    <div class="mt-6 grid gap-6">
                        <TourEmbed
                            v-if="home.virtualTour"
                            :src="home.virtualTour"
                            :title="`Virtual tour of ${home.name}`"
                            kind="tour"
                        />
                        <TourEmbed
                            v-if="home.video"
                            :src="home.video"
                            :title="`Video of ${home.name}`"
                            kind="video"
                        />
                    </div>
                </section>

                <section
                    v-if="home.houseRules.length"
                    aria-labelledby="rules-title"
                >
                    <SectionTitle id="rules-title">House rules</SectionTitle>
                    <ul
                        class="mt-6 list-disc space-y-2 pl-6 marker:text-gold-500"
                    >
                        <li v-for="rule in home.houseRules" :key="rule">
                            {{ rule }}
                        </li>
                    </ul>
                </section>

                <section
                    v-if="area?.transport?.length"
                    aria-labelledby="transport-title"
                >
                    <SectionTitle id="transport-title"
                        >Getting about</SectionTitle
                    >
                    <ul
                        class="mt-6 divide-y divide-border border-y border-border"
                    >
                        <li
                            v-for="stop in area.transport"
                            :key="stop.name"
                            class="flex items-start gap-3 py-3"
                        >
                            <TrainFront
                                class="mt-1 size-5 shrink-0 text-tyrian-500"
                                aria-hidden="true"
                            />
                            <span>
                                <span class="block font-medium">{{
                                    stop.name
                                }}</span>
                                <span class="block text-muted-foreground">{{
                                    stop.detail
                                }}</span>
                            </span>
                        </li>
                    </ul>
                </section>

                <section v-if="map" aria-labelledby="map-title">
                    <SectionTitle id="map-title">The area</SectionTitle>
                    <p v-if="area" class="mt-2 text-muted-foreground">
                        {{ area.tagline }}
                        <Link
                            :href="area.url"
                            class="font-medium text-tyrian-600 underline underline-offset-4 dark:text-tyrian-300"
                            >More about {{ area.name }}</Link
                        >
                    </p>
                    <div class="mt-6">
                        <LeafletMap
                            :lat="map.lat"
                            :lng="map.lng"
                            :label="map.label"
                            :places="places"
                            :highlight="focused"
                        />
                    </div>
                    <div class="mt-6">
                        <MapLinks :links="map.links" :label="map.label" />
                    </div>
                    <div v-if="places.length" class="mt-10">
                        <PlaceList
                            :places="places"
                            @focus="(id) => (focused = id)"
                        />
                    </div>
                </section>
            </div>

            <div class="lg:sticky lg:top-24 lg:self-start">
                <EnquireCard
                    :price="home.price?.label ?? null"
                    :per="home.price?.per ?? null"
                    :availability="home.availability"
                    :bills="
                        home.billsIncluded
                            ? 'included'
                            : shortStay
                              ? null
                              : 'extra'
                    "
                    :notes="[
                        home.minNights
                            ? `Stays of ${home.minNights} nights or more`
                            : null,
                        home.deposit
                            ? `Deposit ${money(home.deposit)}, protected in a government scheme`
                            : null,
                    ]"
                    :primary="primary"
                    :secondary="secondary"
                />
            </div>
        </div>

        <section
            v-if="similar.length"
            aria-labelledby="similar-title"
            class="mt-24"
        >
            <SectionTitle id="similar-title">You might also like</SectionTitle>
            <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <li v-for="other in similar" :key="other.id" class="flex">
                    <PropertyCard :home="other" class="w-full" />
                </li>
            </ul>
        </section>
    </div>
</template>
