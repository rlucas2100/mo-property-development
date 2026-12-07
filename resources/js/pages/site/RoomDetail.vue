<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import { computed } from 'vue';
import Prose from '@/components/Prose.vue';
import ReadAloudButton from '@/components/ReadAloudButton.vue';
import EnquireCard from '@/components/site/EnquireCard.vue';
import FactList from '@/components/site/FactList.vue';
import Gallery from '@/components/site/Gallery.vue';
import LeafletMap from '@/components/site/LeafletMap.vue';
import MapLinks from '@/components/site/MapLinks.vue';
import RoomCard from '@/components/site/RoomCard.vue';
import SectionTitle from '@/components/site/SectionTitle.vue';
import { date, money } from '@/lib/format';
import { home as homeRoute } from '@/routes';
import { create as enquire } from '@/routes/enquiries';
import type { Image, MapInfo, PropertyCard, RoomCard as Room } from '@/types';

const props = defineProps<{
    room: Room;
    home: PropertyCard & {
        houseRules: string[];
        allFeatures: string[];
        billsNote: string | null;
    };
    photos: Image[];
    otherRooms: Room[];
    map: MapInfo | null;
}>();

const query = (type: string) => ({
    query: { type, home: props.home.slug, room: props.room.slug },
});
const facts = computed(() => [
    { label: 'Room', value: props.room.type },
    {
        label: 'Size',
        value: props.room.size
            ? `About ${props.room.size} square metres`
            : null,
    },
    { label: 'Floor', value: props.room.floor },
    { label: 'Rent', value: `${props.room.rentLabel} a month` },
    {
        label: 'Bills',
        value: props.room.billsIncluded ? 'Included' : 'Not included',
    },
    {
        label: 'Free from',
        value: props.room.availableFrom ? date(props.room.availableFrom) : null,
    },
    {
        label: 'Deposit',
        value: props.room.deposit ? money(props.room.deposit) : null,
    },
    {
        label: 'Holding deposit',
        value: props.room.holdingDeposit
            ? money(props.room.holdingDeposit)
            : null,
    },
]);
const readText = computed(() =>
    [`${props.room.name} at ${props.home.name}`, props.room.description]
        .filter(Boolean)
        .join('. '),
);
</script>

<template>
    <Head :title="`${room.name} at ${home.name}`" />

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
                    <Link :href="home.url" class="hover:underline">{{
                        home.name
                    }}</Link>
                </li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="font-medium text-foreground">
                    {{ room.name }}
                </li>
            </ol>
        </nav>

        <header class="mt-6 max-w-4xl">
            <p class="text-muted-foreground">
                A room at
                <Link
                    :href="home.url"
                    class="font-medium underline underline-offset-4"
                    >{{ home.name }}</Link
                ><template v-if="home.area">, {{ home.area.name }}</template>
            </p>
            <h1
                class="mt-1 font-display text-[2.75rem] leading-[1.05] font-semibold text-tyrian-800 sm:text-[3.5rem] dark:text-white"
            >
                {{ room.name }}
            </h1>
        </header>

        <div class="mt-8">
            <Gallery :photos="photos" :name="room.name" :art="home.art" />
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
                            >About the room</SectionTitle
                        >
                        <ReadAloudButton :text="readText" />
                    </div>
                    <div class="mt-4 text-lg">
                        <Prose :text="room.description" />
                    </div>
                    <ul
                        v-if="room.features.length"
                        class="mt-6 grid gap-x-8 gap-y-3 sm:grid-cols-2"
                    >
                        <li
                            v-for="feature in room.features"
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
                    <div class="mt-8">
                        <FactList :facts="facts" />
                    </div>
                </section>

                <section
                    v-if="home.allFeatures.length"
                    aria-labelledby="shared-title"
                >
                    <SectionTitle id="shared-title"
                        >Shared with the flat</SectionTitle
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
                    <p v-if="home.billsNote" class="mt-4">
                        <strong>{{
                            room.billsIncluded
                                ? 'Included in the rent:'
                                : 'Bills:'
                        }}</strong>
                        {{ home.billsNote }}
                    </p>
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

                <section v-if="otherRooms.length" aria-labelledby="other-title">
                    <SectionTitle id="other-title"
                        >Other rooms in {{ home.name }}</SectionTitle
                    >
                    <ul class="mt-6 grid gap-4">
                        <li v-for="other in otherRooms" :key="other.id">
                            <RoomCard :room="other" :art="home.art" />
                        </li>
                    </ul>
                </section>

                <section v-if="map" aria-labelledby="map-title">
                    <SectionTitle id="map-title">Where it is</SectionTitle>
                    <div class="mt-6">
                        <LeafletMap
                            :lat="map.lat"
                            :lng="map.lng"
                            :label="map.label"
                        />
                    </div>
                    <div class="mt-6">
                        <MapLinks :links="map.links" :label="map.label" />
                    </div>
                </section>
            </div>

            <div class="lg:sticky lg:top-24 lg:self-start">
                <EnquireCard
                    :price="room.rentLabel"
                    per="a month"
                    :availability="room.availability"
                    :bills="room.billsIncluded ? 'included' : 'extra'"
                    :notes="[
                        room.deposit
                            ? `Deposit ${money(room.deposit)}, protected in a government scheme`
                            : null,
                        room.holdingDeposit
                            ? `Holding deposit ${money(room.holdingDeposit)} to reserve the room`
                            : null,
                    ]"
                    :primary="{
                        label: 'Book a viewing',
                        href: enquire.url(query('viewing')),
                    }"
                    :secondary="{
                        label: 'Ask about this room',
                        href: enquire.url(query('rent')),
                    }"
                />
            </div>
        </div>
    </div>
</template>
