<script setup lang="ts">
/*
| Map of a home and the places around it. Loads only when scrolled into
| view, doesn't grab the scroll wheel until clicked, and every place on it
| is also listed in words below the map.
*/
import 'leaflet/dist/leaflet.css';
import type { Map as LeafletMap } from 'leaflet';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { track } from '@/lib/statistics';
import type { Place } from '@/types';

const props = withDefaults(
    defineProps<{
        lat: number;
        lng: number;
        zoom?: number;
        label: string;
        places?: Place[];
        markHome?: boolean;
        homes?: {
            lat: number | null;
            lng: number | null;
            name: string;
            url: string;
        }[];
        highlight?: number | null;
    }>(),
    {
        zoom: 14,
        places: () => [],
        markHome: true,
        homes: () => [],
        highlight: null,
    },
);

const el = ref<HTMLElement | null>(null);
const ready = ref(false);
const failed = ref(false);
let map: LeafletMap | null = null;
let observer: IntersectionObserver | null = null;
let tracked = false;
const markers = new Map<number, import('leaflet').Marker>();

const colours: Record<string, string> = {
    transport: '#2f7f9e',
    park: '#3f7d4e',
    shopping: '#b4673a',
    food: '#c2557a',
    landmark: '#8f6f37',
    culture: '#7c4f9f',
    health: '#a1262e',
    sport: '#4f6fa8',
    education: '#5e6b3a',
};

// Rough distance in km: plenty for choosing what to fit on the map.
function km(lat1: number, lng1: number, lat2: number, lng2: number): number {
    const x = (lng2 - lng1) * Math.cos((((lat1 + lat2) / 2) * Math.PI) / 180);
    const y = lat2 - lat1;

    return Math.sqrt(x * x + y * y) * 111.32;
}

function escape(text: string): string {
    return text.replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);
}

async function build(): Promise<void> {
    if (!el.value || map) {
        return;
    }

    try {
        const L = (await import('leaflet')).default;

        map = L.map(el.value, {
            center: [props.lat, props.lng],
            zoom: props.zoom,
            scrollWheelZoom: false,
            attributionControl: true,
        });
        // OpenStreetMap's own tiles: free for a small site, with credit shown on the map.
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            referrerPolicy: 'strict-origin-when-cross-origin',
            attribution:
                '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(map);

        const points: [number, number][] = [[props.lat, props.lng]];

        if (props.markHome) {
            L.marker([props.lat, props.lng], {
                title: props.label,
                alt: props.label,
                zIndexOffset: 1000,
                icon: L.divIcon({
                    className: '',
                    iconSize: [40, 48],
                    iconAnchor: [20, 46],
                    popupAnchor: [0, -40],
                    html: '<svg viewBox="0 0 40 48" width="40" height="48" aria-hidden="true"><path d="M20 47C20 47 3 29 3 18a17 17 0 0 1 34 0c0 11-17 29-17 29Z" fill="#3B1550" stroke="#C9A96E" stroke-width="2"/><path d="M13 26v-6a7 7 0 0 1 14 0v6M13 20h14" fill="none" stroke="#C9A96E" stroke-width="2" stroke-linecap="round"/></svg>',
                }),
            })
                .addTo(map)
                .bindPopup(
                    `<strong>${escape(props.label)}</strong><br>Roughly here: the pin shows the street, not the front door.`,
                );
        }

        for (const home of props.homes) {
            if (home.lat === null || home.lng === null) {
                continue;
            }

            points.push([home.lat, home.lng]);
            L.marker([home.lat, home.lng], {
                title: home.name,
                alt: home.name,
                zIndexOffset: 900,
                icon: L.divIcon({
                    className: '',
                    iconSize: [32, 40],
                    iconAnchor: [16, 38],
                    popupAnchor: [0, -32],
                    html: '<svg viewBox="0 0 40 48" width="32" height="40" aria-hidden="true"><path d="M20 47C20 47 3 29 3 18a17 17 0 0 1 34 0c0 11-17 29-17 29Z" fill="#3B1550" stroke="#C9A96E" stroke-width="2"/><circle cx="20" cy="18" r="5" fill="#C9A96E"/></svg>',
                }),
            })
                .addTo(map)
                .bindPopup(
                    `<strong>${escape(home.name)}</strong><br><a href="${escape(home.url)}">See this home</a>`,
                );
        }

        // Fit the nearby places; farther ones keep a pin and pan into view when chosen.
        const byDistance = [...props.places].sort(
            (a, b) =>
                km(props.lat, props.lng, a.lat, a.lng) -
                km(props.lat, props.lng, b.lat, b.lng),
        );
        byDistance
            .filter(
                (place, index) =>
                    index < 4 ||
                    km(props.lat, props.lng, place.lat, place.lng) <= 2.5,
            )
            .forEach((place) => points.push([place.lat, place.lng]));

        for (const place of props.places) {
            const colour = colours[place.category] ?? '#5b2a86';
            const marker = L.marker([place.lat, place.lng], {
                title: place.name,
                alt: place.name,
                icon: L.divIcon({
                    className: '',
                    iconSize: [22, 22],
                    iconAnchor: [11, 11],
                    popupAnchor: [0, -10],
                    html: `<span style="display:block;width:22px;height:22px;border-radius:9999px;background:${colour};border:3px solid #fff;box-shadow:0 1px 4px rgb(0 0 0 / .35)"></span>`,
                }),
            })
                .addTo(map)
                .bindPopup(
                    `<strong>${escape(place.name)}</strong><br>${escape(place.categoryLabel)}${place.walk ? `, ${place.walk} min walk` : ''}<br><a href="${escape(place.links.directions)}" target="_blank" rel="noopener">Directions</a>`,
                );
            markers.set(place.id, marker);
        }

        if (points.length > 1) {
            map.fitBounds(L.latLngBounds(points), {
                padding: [36, 36],
                maxZoom: 15,
            });
        }

        const firstUse = () => {
            if (!tracked) {
                tracked = true;
                track('map');
            }
        };
        map.on('click', () => {
            map?.scrollWheelZoom.enable();
            firstUse();
        });
        map.on('dragstart', firstUse);
        map.on('popupopen', firstUse);
        map.getContainer().addEventListener('mouseleave', () =>
            map?.scrollWheelZoom.disable(),
        );
        ready.value = true;
    } catch {
        failed.value = true;
    }
}

watch(
    () => props.highlight,
    (id) => {
        if (id !== null && markers.has(id)) {
            markers.get(id)?.openPopup();
        }
    },
);

onMounted(() => {
    if (!el.value) {
        return;
    }

    if (!('IntersectionObserver' in window)) {
        void build();

        return;
    }

    observer = new IntersectionObserver(
        (entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                observer?.disconnect();
                void build();
            }
        },
        { rootMargin: '200px' },
    );
    observer.observe(el.value);
});

onBeforeUnmount(() => {
    observer?.disconnect();
    map?.remove();
    map = null;
});
</script>

<template>
    <div
        class="relative isolate overflow-hidden rounded-2xl border border-border bg-muted"
    >
        <div
            ref="el"
            role="region"
            :aria-label="`Map of ${label} and places nearby`"
            class="h-[22rem] w-full sm:h-[26rem]"
        />
        <p
            v-if="!ready && !failed"
            class="absolute inset-0 flex items-center justify-center text-muted-foreground"
        >
            Loading the map
        </p>
        <p
            v-if="failed"
            class="absolute inset-0 flex items-center justify-center p-6 text-center text-muted-foreground"
        >
            The map couldn't load just now. The places are listed below.
        </p>
    </div>
</template>
