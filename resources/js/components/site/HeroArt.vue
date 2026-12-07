<script setup lang="ts">
/*
| Scenery along the bottom of the London and Surrey bands, drawn rather
| than photographed: Battersea at dusk, and the Surrey Hills.
*/
import { useId } from 'vue';

defineProps<{ scene: 'battersea' | 'leafy' | string | null }>();
const uid = useId().replace(/[^a-zA-Z0-9-]/g, '');

// Far skyline blocks: [x, width, height]
const skyline: [number, number, number][] = [
    [0, 70, 70],
    [64, 40, 110],
    [100, 90, 60],
    [184, 36, 130],
    [214, 80, 80],
    [290, 50, 100],
    [336, 110, 55],
    [440, 30, 120],
    [466, 90, 75],
    [1210, 60, 90],
    [1266, 40, 140],
    [1300, 90, 70],
    [1384, 56, 105],
];
// Battersea Park trees: [cx, cy, r]
const parkTrees: [number, number, number][] = [
    [560, 300, 26],
    [598, 292, 32],
    [640, 302, 24],
    [676, 290, 34],
    [716, 300, 26],
    [752, 294, 30],
    [790, 304, 22],
    [826, 296, 28],
    [860, 304, 20],
];
// Surrey Hills canopies on three ridges.
const farTrees: [number, number, number][] = Array.from(
    { length: 26 },
    (_, i) => [
        20 + i * 56 + (i % 3) * 9,
        196 - Math.round(18 * Math.sin(i / 3.2)) + (i % 2) * 6,
        12 + (i % 4) * 2,
    ],
);
const midTrees: [number, number, number][] = Array.from(
    { length: 20 },
    (_, i) => [
        10 + i * 74 + (i % 2) * 18,
        246 - Math.round(16 * Math.sin(i / 2.4 + 1)) + (i % 3) * 5,
        20 + (i % 3) * 4,
    ],
);
const nearTrees: [number, number, number][] = [
    [40, 300, 46],
    [110, 314, 38],
    [1300, 306, 44],
    [1380, 296, 52],
    [1440, 314, 40],
];
// Chimneys of the power station: centre x.
const chimneys = [950, 992, 1092, 1134];
</script>

<template>
    <svg
        viewBox="0 0 1440 360"
        preserveAspectRatio="xMidYMax slice"
        aria-hidden="true"
        focusable="false"
        class="block size-full"
    >
        <template v-if="scene === 'battersea'">
            <defs>
                <linearGradient
                    :id="`${uid}-river`"
                    x1="0"
                    y1="0"
                    x2="0"
                    y2="1"
                >
                    <stop offset="0" stop-color="#1a0724" stop-opacity="0.5" />
                    <stop offset="1" stop-color="#12051a" />
                </linearGradient>
            </defs>
            <g fill="#2a0f3b" opacity="0.7">
                <rect
                    v-for="([x, w, h], i) in skyline"
                    :key="i"
                    :x="x"
                    :y="330 - h"
                    :width="w"
                    :height="h"
                />
            </g>
            <!-- Railway viaduct towards Clapham Junction, with an evening train -->
            <g stroke="#c9a96e" stroke-width="1.5" fill="#1f0a2b">
                <path d="M40 330V296h480v34" />
                <path
                    v-for="n in 8"
                    :key="n"
                    :d="`M${52 + (n - 1) * 58} 330v-14a22 22 0 0 1 44 0v14`"
                    fill="#2a0f3b"
                />
                <rect
                    x="96"
                    y="270"
                    width="300"
                    height="24"
                    rx="8"
                    fill="#33164a"
                />
                <rect
                    v-for="n in 12"
                    :key="`w${n}`"
                    :x="108 + (n - 1) * 23.5"
                    y="276"
                    width="14"
                    height="9"
                    rx="1.5"
                    :fill="n % 4 === 2 ? '#4a206e' : '#e9cd8f'"
                    fill-opacity="0.85"
                    stroke-width="0.8"
                />
            </g>
            <!-- Battersea Park -->
            <g
                fill="#1d0a28"
                stroke="#c9a96e"
                stroke-width="1.2"
                stroke-opacity="0.7"
            >
                <circle
                    v-for="([cx, cy, r], i) in parkTrees"
                    :key="i"
                    :cx="cx"
                    :cy="cy"
                    :r="r"
                />
            </g>
            <!-- Battersea Power Station -->
            <g stroke="#c9a96e" stroke-width="1.6" stroke-linejoin="round">
                <rect x="902" y="240" width="30" height="90" fill="#1f0a2b" />
                <rect x="1150" y="240" width="30" height="90" fill="#1f0a2b" />
                <rect x="930" y="196" width="222" height="134" fill="#260d34" />
                <path d="M930 214h222" stroke-width="1" opacity="0.6" />
                <path
                    v-for="n in 9"
                    :key="`p${n}`"
                    :d="`M${944 + (n - 1) * 24} 222v96`"
                    stroke-width="1"
                    opacity="0.35"
                />
                <g v-for="x in chimneys" :key="x">
                    <path
                        :d="`M${x - 11} 196 L${x - 8} 92 H${x + 8} L${x + 11} 196 Z`"
                        fill="#f3eef7"
                        fill-opacity="0.92"
                        stroke="#f3eef7"
                        stroke-width="1"
                    />
                    <path
                        :d="`M${x - 9} 104h18`"
                        stroke="#c9a96e"
                        stroke-width="3"
                    />
                    <path
                        :d="`M${x - 10} 92h20`"
                        stroke="#f3eef7"
                        stroke-width="2"
                    />
                </g>
            </g>
            <!-- The Thames -->
            <rect
                y="330"
                width="1440"
                height="30"
                :fill="`url(#${uid}-river)`"
            />
            <g
                stroke="#dcc28f"
                stroke-width="1.4"
                stroke-linecap="round"
                opacity="0.5"
            >
                <path d="M0 340h1440" stroke-dasharray="22 30" />
                <path d="M14 349h1440" stroke-dasharray="12 42" opacity="0.7" />
            </g>
            <path
                d="M0 330.5h1440"
                stroke="#c9a96e"
                stroke-width="1"
                opacity="0.8"
            />
        </template>

        <template v-else>
            <path
                d="M0 214c140-46 260-30 380-52s250-40 380-8 260 40 380 10 210-30 300-12v208H0Z"
                fill="#1d3b31"
                fill-opacity="0.75"
            />
            <path
                d="M0 214c140-46 260-30 380-52s250-40 380-8 260 40 380 10 210-30 300-12"
                fill="none"
                stroke="#dcc28f"
                stroke-width="1.2"
                opacity="0.35"
            />
            <g fill="#20443a" fill-opacity="0.9">
                <circle
                    v-for="([cx, cy, r], i) in farTrees"
                    :key="i"
                    :cx="cx"
                    :cy="cy"
                    :r="r"
                />
            </g>
            <path
                d="M0 262c160-34 300-14 460-26s300-34 460-12 300 28 520 2v134H0Z"
                fill="#173329"
            />
            <path
                d="M0 262c160-34 300-14 460-26s300-34 460-12 300 28 520 2"
                fill="none"
                stroke="#dcc28f"
                stroke-width="1.2"
                opacity="0.45"
            />
            <g
                fill="#1b3a2f"
                stroke="#c9a96e"
                stroke-width="1"
                stroke-opacity="0.45"
            >
                <circle
                    v-for="([cx, cy, r], i) in midTrees"
                    :key="i"
                    :cx="cx"
                    :cy="cy"
                    :r="r"
                />
            </g>
            <path
                d="M0 312c200-22 420-10 640-16s480-18 800 4v60H0Z"
                fill="#10261e"
            />
            <g
                fill="#0f241c"
                stroke="#c9a96e"
                stroke-width="1.2"
                stroke-opacity="0.5"
            >
                <circle
                    v-for="([cx, cy, r], i) in nearTrees"
                    :key="i"
                    :cx="cx"
                    :cy="cy"
                    :r="r"
                />
            </g>
            <path
                d="M560 360c40-30 120-44 200-46"
                fill="none"
                stroke="#dcc28f"
                stroke-width="1.4"
                stroke-dasharray="6 9"
                opacity="0.5"
            />
        </template>
    </svg>
</template>
