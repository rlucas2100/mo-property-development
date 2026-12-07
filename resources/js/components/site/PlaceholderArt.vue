<script setup lang="ts">
/*
| Evening drawings of each kind of home, used until real photos are added.
| Gold lines on Tyrian purple, with a few windows lit.
*/
import { computed, useId } from 'vue';
import type { ArtKind } from '@/types';

const props = withDefaults(defineProps<{ kind?: ArtKind | null }>(), {
    kind: 'terrace',
});
const uid = useId().replace(/[^a-zA-Z0-9-]/g, '');
const art = computed<ArtKind>(() => props.kind ?? 'terrace');

const LIT = '#e9cd8f';
const DARK = '#4a206e';
const BODY = '#33164a';
const ROOF = '#2a0f3b';
const BAY = '#3b1a52';
const DOOR = '#22092e';

function lit(a: number, b: number): boolean {
    return (a * 7 + b * 3) % 5 === 0 || (a + b) % 6 === 2;
}

// Flats: 5 floors of 7 windows, doors on the ground floor.
const blockWindows = Array.from({ length: 5 }, (_, floor) =>
    Array.from({ length: 7 }, (_, n) => ({
        x: 119.5 + n * 30,
        y: 96 + floor * 32,
        door: floor === 4 && (n === 1 || n === 4),
        on: lit(floor, n),
    })),
).flat();
</script>

<template>
    <svg
        viewBox="0 0 400 300"
        preserveAspectRatio="xMidYMid slice"
        aria-hidden="true"
        focusable="false"
        class="block size-full"
    >
        <defs>
            <linearGradient :id="`${uid}-sky`" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#4a206e" />
                <stop offset="0.62" stop-color="#3b1550" />
                <stop offset="1" stop-color="#24092f" />
            </linearGradient>
            <radialGradient :id="`${uid}-glow`" cx="0.74" cy="0.24" r="0.55">
                <stop offset="0" stop-color="#dcc28f" stop-opacity="0.32" />
                <stop offset="1" stop-color="#dcc28f" stop-opacity="0" />
            </radialGradient>
        </defs>
        <rect width="400" height="300" :fill="`url(#${uid}-sky)`" />
        <rect width="400" height="300" :fill="`url(#${uid}-glow)`" />

        <g
            fill="none"
            stroke="#c9a96e"
            stroke-width="1.6"
            stroke-linejoin="round"
            stroke-linecap="round"
        >
            <!-- Flats in a block: deck-access council block with a stair tower -->
            <template v-if="art === 'block'">
                <circle cx="362" cy="192" r="24" fill="#2a0f3b" />
                <path d="M362 216v34" />
                <circle cx="38" cy="208" r="17" fill="#2a0f3b" />
                <path d="M38 225v25" />
                <rect x="72" y="66" width="30" height="184" :fill="ROOF" />
                <rect x="79" y="58" width="16" height="8" :fill="ROOF" />
                <path
                    d="M87 82v150"
                    stroke-dasharray="14 9"
                    stroke-width="3"
                    opacity="0.55"
                />
                <rect x="102" y="90" width="230" height="160" :fill="BODY" />
                <path d="M98 90h238" stroke-width="2.4" />
                <template v-for="floor in 4" :key="floor">
                    <path :d="`M102 ${90 + floor * 32}h230`" />
                    <path
                        :d="`M102 ${81 + floor * 32}h230`"
                        stroke-width="1"
                        opacity="0.6"
                    />
                </template>
                <template v-for="(w, i) in blockWindows" :key="i">
                    <rect
                        v-if="w.door"
                        :x="w.x"
                        :y="w.y"
                        width="15"
                        :height="250 - w.y"
                        :fill="DOOR"
                        stroke-width="1.2"
                    />
                    <rect
                        v-else
                        :x="w.x"
                        :y="w.y"
                        width="15"
                        height="13"
                        rx="1"
                        :fill="w.on ? LIT : DARK"
                        :fill-opacity="w.on ? 0.88 : 1"
                        stroke-width="1.2"
                    />
                </template>
            </template>

            <!-- Semi-detached pair with bay windows and fanlight doors -->
            <template v-else-if="art === 'semi'">
                <circle cx="356" cy="196" r="22" fill="#2a0f3b" />
                <path d="M356 218v32" />
                <rect x="191" y="60" width="18" height="30" :fill="BODY" />
                <path d="M188 60h24M195 60v-6M205 60v-6" />
                <path d="M76 142 150 86h100l74 56Z" :fill="ROOF" />
                <rect x="90" y="142" width="220" height="108" :fill="BODY" />
                <path d="M200 142v108" stroke-dasharray="3 5" opacity="0.5" />
                <g
                    v-for="side in [0, 1]"
                    :key="side"
                    :transform="
                        side ? 'translate(400 0) scale(-1 1)' : undefined
                    "
                >
                    <rect
                        x="106"
                        y="156"
                        width="36"
                        height="28"
                        :fill="side ? DARK : LIT"
                        :fill-opacity="side ? 1 : 0.85"
                    />
                    <path d="M124 156v28" stroke-width="1.2" />
                    <rect
                        x="160"
                        y="160"
                        width="22"
                        height="20"
                        :fill="side ? LIT : DARK"
                        :fill-opacity="side ? 0.85 : 1"
                    />
                    <path d="M98 250v-46l10-10h34l10 10v46" :fill="BAY" />
                    <path d="M96 204h58" stroke-width="2" />
                    <rect
                        x="110"
                        y="208"
                        width="30"
                        height="30"
                        :fill="LIT"
                        fill-opacity="0.8"
                    />
                    <path d="M120 208v30M130 208v30" stroke-width="1" />
                    <path d="M162 250v-38a10 10 0 0 1 20 0v38" :fill="DOOR" />
                    <path
                        d="M162 212h20M172 212v-8M166 207l3 3M178 207l-3 3"
                        stroke-width="1.1"
                    />
                    <rect
                        x="84"
                        y="238"
                        width="56"
                        height="12"
                        rx="6"
                        fill="#26203a"
                        stroke-width="1"
                    />
                </g>
            </template>

            <!-- Country cottage in the Surrey Hills -->
            <template v-else-if="art === 'cottage'">
                <path
                    d="M0 200c80-34 150-14 220-28s120-16 180 10v68H0Z"
                    fill="#2c1c40"
                    stroke="none"
                />
                <path
                    d="M0 200c80-34 150-14 220-28s120-16 180 10"
                    opacity="0.45"
                />
                <path
                    d="M0 226c90-20 170-6 260-16s100-4 140 4v36H0Z"
                    fill="#1f3329"
                    stroke="none"
                />
                <path d="M0 226c90-20 170-6 260-16s100-4 140 4" opacity="0.5" />
                <circle cx="60" cy="186" r="22" fill="#1d3a2f" />
                <circle cx="82" cy="200" r="16" fill="#1d3a2f" />
                <circle cx="42" cy="204" r="14" fill="#1d3a2f" />
                <path d="M62 208v42" />
                <circle cx="344" cy="182" r="24" fill="#1d3a2f" />
                <circle cx="366" cy="198" r="15" fill="#1d3a2f" />
                <path d="M346 206v44" />
                <rect x="238" y="92" width="16" height="32" :fill="BODY" />
                <path d="M235 92h22" />
                <path d="M116 172 166 108h88l50 64Z" :fill="ROOF" />
                <path d="M141 140h138" stroke-width="1" opacity="0.5" />
                <rect x="130" y="172" width="160" height="78" :fill="BODY" />
                <rect
                    x="148"
                    y="190"
                    width="30"
                    height="24"
                    :fill="LIT"
                    fill-opacity="0.88"
                />
                <path d="M163 190v24M148 202h30" stroke-width="1.1" />
                <rect x="242" y="190" width="30" height="24" :fill="DARK" />
                <path d="M257 190v24M242 202h30" stroke-width="1.1" />
                <path d="M198 250v-46h24v46" :fill="DOOR" />
                <path d="M190 204 210 189l20 15" stroke-width="2" />
                <path
                    d="M120 250c4-8 14-10 20-4M286 250c4-9 14-10 20-3"
                    opacity="0.6"
                />
            </template>

            <!-- Victorian terrace -->
            <template v-else>
                <path d="M48 120 70 100h260l22 20Z" :fill="ROOF" />
                <template v-for="n in 4" :key="`c${n}`">
                    <rect
                        :x="50 + (n - 1) * 95"
                        y="92"
                        width="16"
                        height="22"
                        :fill="BODY"
                    />
                    <path :d="`M${47 + (n - 1) * 95} 92h22`" />
                </template>
                <g
                    v-for="n in 3"
                    :key="n"
                    :transform="`translate(${58 + (n - 1) * 95} 0)`"
                >
                    <rect x="0" y="118" width="95" height="132" :fill="BODY" />
                    <path d="M-3 118h101" stroke-width="2.4" />
                    <path d="M0 125h95" stroke-width="1" opacity="0.5" />
                    <rect
                        x="12"
                        y="138"
                        width="22"
                        height="34"
                        :fill="lit(n, 1) ? LIT : DARK"
                        :fill-opacity="lit(n, 1) ? 0.85 : 1"
                    />
                    <path d="M12 155h22" stroke-width="1.1" />
                    <rect
                        x="58"
                        y="138"
                        width="22"
                        height="34"
                        :fill="lit(n, 4) ? LIT : DARK"
                        :fill-opacity="lit(n, 4) ? 0.85 : 1"
                    />
                    <path d="M58 155h22" stroke-width="1.1" />
                    <path d="M8 250v-50l8-8h24l8 8v50" :fill="BAY" />
                    <path d="M6 200h44" stroke-width="2" />
                    <rect
                        x="18"
                        y="203"
                        width="20"
                        height="28"
                        :fill="n === 2 ? DARK : LIT"
                        :fill-opacity="n === 2 ? 1 : 0.8"
                    />
                    <path d="M60 250v-40a11 11 0 0 1 22 0v40" :fill="DOOR" />
                    <path
                        d="M60 210h22M71 210v-9M64 204l3 3M78 204l-3 3"
                        stroke-width="1.1"
                    />
                </g>
            </template>
        </g>

        <path
            d="M0 250.5h400"
            stroke="#c9a96e"
            stroke-width="1"
            opacity="0.75"
        />
        <rect y="251" width="400" height="49" fill="#1a0724" opacity="0.32" />
        <path
            d="M0 262h400"
            stroke="#c9a96e"
            stroke-width="0.8"
            stroke-dasharray="2 10"
            opacity="0.35"
        />
    </svg>
</template>
