<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import HeroArt from '@/components/site/HeroArt.vue';
import PlaceholderArt from '@/components/site/PlaceholderArt.vue';
import PropertyCard from '@/components/site/PropertyCard.vue';
import RoomCard from '@/components/site/RoomCard.vue';
import { Button } from '@/components/ui/button';
import { money, plural } from '@/lib/format';
import { london, surrey } from '@/routes';
import { create as enquire } from '@/routes/enquiries';
import { index as homesIndex } from '@/routes/properties';
import { help as tenantsHelp } from '@/routes/tenants';
import type {
    AreaSummary,
    ArtKind,
    PropertyCard as Card,
    RoomCard as Room,
} from '@/types';

const props = defineProps<{
    homes: Card[];
    rooms: (Room & { home: string; homeUrl: string; art: ArtKind | null })[];
    areas: (AreaSummary & { homes: number })[];
    counts: { homes: number; rooms: number; available: number };
}>();

const page = usePage();
const brand = computed(() => page.props.site?.brand ?? 'MoLiving');
const roomsFrom = computed(() => {
    const prices = props.homes
        .filter((home) => home.letType === 'rooms' && home.price)
        .map((home) => home.price!.amount);

    return prices.length ? money(Math.min(...prices)) : null;
});
const regions = computed(() => [
    {
        key: 'london',
        name: 'London',
        url: london.url(),
        line: 'Clapham Junction and the commons, Hammersmith in the west, and a flat on the river at London Bridge.',
        homes: props.areas
            .filter((area) => area.region === 'london')
            .reduce((sum, area) => sum + area.homes, 0),
    },
    {
        key: 'surrey',
        name: 'Surrey',
        url: surrey.url(),
        line: 'A cottage in the Surrey Hills near Dorking. Woods, vineyards and long walks, under an hour from London.',
        homes: props.areas
            .filter((area) => area.region === 'surrey')
            .reduce((sum, area) => sum + area.homes, 0),
    },
]);
const reasons = [
    {
        title: 'Privately run, not an agency',
        body: 'You deal with us directly, not a letting agent. No call centre, and no passing you from one person to another.',
    },
    {
        title: 'Repairs taken seriously',
        body: 'Report a problem online at any time, with photos. Emergencies like no heating or a leak are made safe within 24 hours.',
    },
    {
        title: 'Clear, fair rent',
        body: 'Every room shows its rent up front, and there are no admin fees. You always know what you pay and when.',
    },
];
</script>

<template>
    <Head :title="brand" />

    <section class="dye-band overflow-hidden" aria-labelledby="hero-title">
        <div
            class="relative z-10 mx-auto max-w-7xl px-4 pt-16 pb-52 sm:px-6 sm:pt-24 sm:pb-64 lg:px-8 lg:pt-28 lg:pb-72"
        >
            <div class="max-w-3xl">
                <h1
                    id="hero-title"
                    class="font-display text-[3rem] leading-[1.02] font-medium tracking-tight text-balance sm:text-[4.25rem] lg:text-[5rem]"
                >
                    Privately owned homes, personally looked after
                </h1>
                <p
                    class="mt-6 max-w-2xl text-lg leading-relaxed text-tyrian-100 sm:text-xl"
                >
                    <template v-if="roomsFrom"
                        >Rooms in Clapham Junction and Hammersmith from
                        {{ roomsFrom }} a month, plus bills.
                    </template>
                    Whole flats and family houses across London, and short stays
                    in Clapham Junction and the Surrey Hills.
                </p>
                <div class="mt-9 flex flex-wrap gap-3">
                    <Button
                        as-child
                        class="min-h-12 bg-gold-400 px-6 text-base text-tyrian-950 hover:bg-gold-300"
                    >
                        <Link :href="homesIndex.url()"
                            >See rooms and homes</Link
                        >
                    </Button>
                    <Button
                        as-child
                        variant="outline"
                        class="min-h-12 border-white/40 bg-transparent px-6 text-base text-white hover:bg-white/10 hover:text-white"
                    >
                        <Link :href="enquire.url()">Ask us a question</Link>
                    </Button>
                </div>
                <p
                    v-if="counts.available"
                    class="mt-8 inline-flex items-center gap-2.5 text-tyrian-100"
                >
                    <span
                        class="size-2.5 rounded-full bg-emerald-400"
                        aria-hidden="true"
                    />
                    {{ plural(counts.available, 'room') }} free to rent now
                </p>
            </div>
        </div>
        <div
            class="absolute inset-x-0 bottom-0 h-44 sm:h-60 lg:h-72"
            aria-hidden="true"
        >
            <HeroArt scene="battersea" />
        </div>
    </section>

    <section
        v-if="rooms.length"
        aria-labelledby="rooms-title"
        class="mx-auto max-w-7xl px-4 pt-20 sm:px-6 lg:px-8"
    >
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2
                    id="rooms-title"
                    class="font-display text-4xl font-semibold text-tyrian-800 dark:text-white"
                >
                    Rooms free now
                </h2>
                <p class="mt-2 max-w-xl text-muted-foreground">
                    Furnished double rooms in shared flats and houses, with a
                    few friendly housemates.
                </p>
            </div>
        </div>
        <ul class="mt-8 grid gap-4 md:grid-cols-2">
            <li v-for="room in rooms" :key="room.id">
                <RoomCard :room="room" :art="room.art" :home-name="room.home" />
            </li>
        </ul>
    </section>

    <section
        aria-labelledby="homes-title"
        class="mx-auto max-w-7xl px-4 pt-20 sm:px-6 lg:px-8"
    >
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2
                id="homes-title"
                class="font-display text-4xl font-semibold text-tyrian-800 dark:text-white"
            >
                Our homes
            </h2>
            <Link
                :href="homesIndex.url()"
                class="font-medium text-tyrian-600 underline underline-offset-4 dark:text-tyrian-300"
                >See all {{ counts.homes }} homes</Link
            >
        </div>
        <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <li v-for="home in homes.slice(0, 6)" :key="home.id" class="flex">
                <PropertyCard :home="home" class="w-full" />
            </li>
        </ul>
    </section>

    <section
        aria-labelledby="places-title"
        class="mx-auto max-w-7xl px-4 pt-24 sm:px-6 lg:px-8"
    >
        <h2
            id="places-title"
            class="font-display text-4xl font-semibold text-tyrian-800 dark:text-white"
        >
            Two places to live
        </h2>
        <div class="mt-8 grid gap-6 lg:grid-cols-2">
            <Link
                v-for="region in regions"
                :key="region.key"
                :href="region.url"
                class="group relative flex min-h-[25rem] flex-col overflow-hidden rounded-2xl text-white"
                :class="region.key === 'london' ? 'dye-band' : 'leaf-band'"
            >
                <div class="relative z-10 max-w-lg p-7 sm:p-8">
                    <h3
                        class="font-display text-[2.4rem] leading-tight font-semibold"
                    >
                        {{ region.name }}
                    </h3>
                    <p class="mt-2 text-lg text-white/90">{{ region.line }}</p>
                    <p
                        class="mt-4 font-semibold text-gold-200 underline underline-offset-4 group-hover:text-gold-100"
                    >
                        Homes in {{ region.name
                        }}<template v-if="region.homes">
                            ({{ region.homes }})</template
                        >
                    </p>
                </div>
                <div class="mt-auto h-40 sm:h-48" aria-hidden="true">
                    <HeroArt
                        :scene="region.key === 'london' ? 'battersea' : 'leafy'"
                    />
                </div>
            </Link>
        </div>
    </section>

    <section
        aria-labelledby="why-title"
        class="mx-auto max-w-7xl px-4 pt-24 sm:px-6 lg:px-8"
    >
        <div class="grid gap-10 lg:grid-cols-[2fr_3fr] lg:gap-16">
            <div>
                <h2
                    id="why-title"
                    class="font-display text-4xl font-semibold text-tyrian-800 dark:text-white"
                >
                    Why rent from us
                </h2>
                <div
                    class="mt-6 hidden aspect-[4/3] overflow-hidden rounded-2xl lg:block"
                >
                    <PlaceholderArt kind="terrace" />
                </div>
            </div>
            <dl class="divide-y divide-border border-y border-border">
                <div v-for="reason in reasons" :key="reason.title" class="py-6">
                    <dt class="text-xl font-semibold">{{ reason.title }}</dt>
                    <dd class="mt-2 max-w-xl text-muted-foreground">
                        {{ reason.body }}
                    </dd>
                </div>
                <div class="py-6">
                    <dt class="text-xl font-semibold">Already live with us?</dt>
                    <dd class="mt-2 max-w-xl text-muted-foreground">
                        Report a repair, send us a message or check what counts
                        as an emergency on the
                        <Link
                            :href="tenantsHelp.url()"
                            class="font-medium text-tyrian-600 underline underline-offset-4 dark:text-tyrian-300"
                            >help for tenants</Link
                        >
                        page.
                    </dd>
                </div>
            </dl>
        </div>
    </section>
</template>
