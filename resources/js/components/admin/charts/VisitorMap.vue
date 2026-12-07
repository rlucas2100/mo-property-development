<script setup lang="ts">
/*
 * Roughly where visitors were, by town: bigger circles mean more visits.
 * Towns come from the visitor's internet address, looked up when they visit
 * and then thrown away, so they are approximate. Every town is also listed
 * in words beside the map.
 */
import 'leaflet/dist/leaflet.css';
import type { LayerGroup, Map as LeafletMap } from 'leaflet';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { readVar } from '@/lib/chart';
import { count } from '@/lib/format';

type Town = {
    key: string;
    label: string;
    visits: number;
    lat: number | null;
    lng: number | null;
};

const props = defineProps<{ towns: Town[]; label: string }>();

const el = ref<HTMLElement | null>(null);
const failed = ref(false);
let map: LeafletMap | null = null;
let layer: LayerGroup | null = null;
let leaflet: typeof import('leaflet') | null = null;
let observer: IntersectionObserver | null = null;

function escape(text: string): string {
    return text.replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);
}

function draw(): void {
    if (!map || !leaflet) {
        return;
    }

    const L = leaflet;
    layer?.remove();
    layer = L.layerGroup().addTo(map);

    const towns = props.towns.filter(
        (t): t is Town & { lat: number; lng: number } =>
            t.lat !== null && t.lng !== null && t.visits > 0,
    );
    const most = Math.max(1, ...towns.map((t) => t.visits));
    const fill = readVar('--chart-1', '#6f3e9d');
    const ring = readVar('--card', '#ffffff');

    // Biggest first, so the small circles sit on top and stay visible.
    [...towns]
        .sort((a, b) => b.visits - a.visits)
        .forEach((town) => {
            L.circleMarker([town.lat, town.lng], {
                radius: 5 + 17 * Math.sqrt(town.visits / most),
                color: ring,
                weight: 2,
                fillColor: fill,
                fillOpacity: 0.72,
            })
                .bindTooltip(
                    `<strong>${count(town.visits)}</strong> ${town.visits === 1 ? 'visit' : 'visits'}, ${escape(town.label)}`,
                )
                .addTo(layer!);
        });

    if (towns.length) {
        map.fitBounds(
            L.latLngBounds(
                towns.map((t) => [t.lat, t.lng] as [number, number]),
            ),
            { padding: [28, 28], maxZoom: 9 },
        );
    }
}

async function build(): Promise<void> {
    if (!el.value || map) {
        return;
    }

    try {
        leaflet = (await import('leaflet')).default;
        const L = leaflet;
        map = L.map(el.value, {
            center: [54, -2.5],
            zoom: 5,
            scrollWheelZoom: false,
            attributionControl: true,
        });
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 12,
            referrerPolicy: 'strict-origin-when-cross-origin',
            attribution:
                '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        }).addTo(map);
        draw();
    } catch {
        failed.value = true;
    }
}

onMounted(() => {
    if (!el.value) {
        return;
    }

    observer = new IntersectionObserver((entries) => {
        if (entries.some((e) => e.isIntersecting)) {
            observer?.disconnect();
            void build();
        }
    });
    observer.observe(el.value);
});

watch(() => props.towns, draw, { deep: true });

onBeforeUnmount(() => {
    observer?.disconnect();
    map?.remove();
    map = null;
});
</script>

<template>
    <div class="relative overflow-hidden rounded-xl border border-border">
        <div
            ref="el"
            class="h-72 w-full bg-muted sm:h-80"
            role="region"
            :aria-label="label"
        />
        <p
            v-if="failed"
            class="absolute inset-0 flex items-center justify-center p-6 text-center text-muted-foreground"
        >
            The map couldn't load. The towns are listed beside it.
        </p>
    </div>
</template>
