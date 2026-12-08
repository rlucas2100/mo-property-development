<script setup lang="ts">
/*
| Scenery along the bottom of the London and Surrey bands, drawn rather
| than photographed: Battersea at dusk, the Thames at London Bridge,
| Hammersmith Bridge, the bandstand on Clapham Common, and the Surrey Hills.
*/
import { useId } from 'vue';

defineProps<{
    scene:
        | 'battersea'
        | 'thames'
        | 'hammersmith'
        | 'commons'
        | 'leafy'
        | string
        | null;
}>();
const uid = useId().replace(/[^a-zA-Z0-9-]/g, '');

const LIT = '#e9cd8f';
const UNLIT = '#4a206e';

// --- The Thames at London Bridge -----------------------------------------
// The City across the river, behind the Tower of London: [x, width, height]
const cityBlocks: [number, number, number][] = [
    [0, 56, 64],
    [52, 40, 98],
    [150, 34, 124],
    [186, 62, 86],
    [244, 44, 104],
    [286, 70, 72],
    [386, 50, 66],
    [432, 30, 80],
];
// Lit office windows in the City: [x, y]
const cityLights: [number, number][] = [
    [62, 214],
    [70, 232],
    [158, 190],
    [166, 208],
    [204, 214],
    [214, 242],
    [254, 206],
    [262, 232],
    [300, 244],
    [356, 172],
    [370, 192],
    [362, 214],
    [376, 236],
    [398, 214],
    [406, 244],
    [440, 238],
];
// Offices along the south bank, beside the Shard: [x, width, height]
const southBlocks: [number, number, number][] = [
    [944, 44, 52],
    [1076, 60, 84],
    [1132, 40, 62],
    [1168, 80, 96],
    [1244, 50, 70],
    [1290, 90, 56],
    [1376, 64, 88],
];
// Lit floors on the Shard, narrowing towards the top: [x, y, width]
const shardLights: [number, number, number][] = [
    130, 158, 186, 214, 242, 270,
].map((y, i) => {
    const half = (y - 84) * 0.17;

    return [i % 2 ? 1030 + half * 0.15 : 1030 - half * 0.75, y, half * 0.6];
});
// Tower Bridge: the centres of its two towers.
const bridgeTowers = [580, 700];
// HMS Belfast's portholes.
const portholes = Array.from({ length: 13 }, (_, i) => 782 + i * 12);

// --- Hammersmith Bridge ----------------------------------------------------
// Offices in the town centre, behind the bridge: [x, width, height]
const hamSkyline: [number, number, number][] = [
    [330, 60, 52],
    [420, 44, 74],
    [600, 70, 46],
    [700, 40, 64],
    [960, 66, 58],
    [1050, 40, 44],
];
// Georgian houses along Upper Mall and Lower Mall: [x, width, height]
const malls = (
    [
        [8, 60, 78],
        [68, 50, 94],
        [118, 66, 72],
        [184, 54, 88],
        [238, 72, 76],
    ] as [number, number, number][]
).map(([x, w, h]) => {
    const cols = w >= 60 ? 3 : 2;
    const windows: { x: number; y: number; on: boolean }[] = [];
    for (let row = 0; 296 - h + 12 + row * 24 + 14 <= 292; row++) {
        for (let col = 0; col < cols; col++) {
            windows.push({
                x: x + (w / cols) * (col + 0.5) - 4,
                y: 296 - h + 12 + row * 24,
                on: (row * 3 + col * 5 + x) % 4 === 0,
            });
        }
    }

    return { x, w, h, windows };
});
// Trees on the river walk in front of the houses: [cx, cy, r]
const hamTrees: [number, number, number][] = [
    [64, 264, 16],
    [182, 258, 20],
    [318, 266, 17],
];
const barnesTrees: [number, number, number][] = [
    [1100, 268, 30],
    [1150, 258, 38],
    [1206, 270, 28],
    [1252, 262, 36],
    [1304, 272, 26],
    [1350, 260, 40],
    [1404, 268, 32],
];
// The towers' centres. The chains rise from the banks over the towers and
// dip to 252 in the middle; the hangers drop from them to the road at 270.
const hamTowers = [560, 880];
const CHAIN = 'M384 270Q500 258 560 184Q720 320 880 184Q940 258 1056 270';
const hangerTops: [number, number][] = [
    ...[0.2, 0.4, 0.6, 0.8].flatMap((t): [number, number][] => {
        const x = 384 + 232 * t - 56 * t * t;
        const y = 270 - 24 * t - 62 * t * t;

        return [
            [x, y],
            [1440 - x, y],
        ];
    }),
    ...Array.from({ length: 15 }, (_, i): [number, number] => {
        const x = 580 + i * 20;
        const t = (x - 560) / 320;

        return [x, 184 + 272 * t * (1 - t)];
    }),
];
const hangers = hangerTops
    .map(([x, y]) => `M${x.toFixed(1)} ${y.toFixed(1)}V270`)
    .join('');
// The eight rowing past: where each rower sits.
const rowers = Array.from({ length: 8 }, (_, i) => 436 + i * 15);

// --- Clapham Common ---------------------------------------------------------
// Victorian houses along the far side of the common: [x, width, height]
const edgeHouses: [number, number, number][] = [
    [0, 46, 40],
    [52, 40, 46],
    [104, 50, 38],
    [230, 44, 44],
    [280, 52, 36],
    [560, 40, 42],
    [870, 48, 40],
    [1150, 44, 46],
    [1200, 50, 38],
    [1330, 46, 44],
    [1384, 56, 40],
];
// Trees on the common: [cx, cy, r]
const commonTrees: [number, number, number][] = [
    [60, 288, 30],
    [118, 280, 38],
    [176, 292, 26],
    [420, 286, 34],
    [476, 278, 40],
    [534, 290, 28],
    [880, 290, 30],
    [934, 282, 36],
    [1380, 288, 34],
    [1432, 294, 26],
];
const bandstandColumns = [652, 686, 720, 754, 788];
// Lamps along the path across the grass: [x, ground level]
const commonLamps: [number, number][] = [
    [910, 318],
    [1000, 313],
];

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

        <template v-else-if="scene === 'thames'">
            <defs>
                <linearGradient
                    :id="`${uid}-thames`"
                    x1="0"
                    y1="0"
                    x2="0"
                    y2="1"
                >
                    <stop offset="0" stop-color="#1a0724" stop-opacity="0.55" />
                    <stop offset="1" stop-color="#12051a" />
                </linearGradient>
            </defs>
            <!-- The City across the river: St Paul's, the Walkie-Talkie, the
                 Gherkin, the Cheesegrater, 22 Bishopsgate and the Scalpel -->
            <g fill="#2a0f3b" opacity="0.7">
                <rect
                    v-for="([x, w, h], i) in cityBlocks"
                    :key="i"
                    :x="x"
                    :y="300 - h"
                    :width="w"
                    :height="h"
                />
                <rect x="102" y="262" width="42" height="38" />
                <path d="M100 262a23 26 0 0 1 46 0Z" />
                <rect x="120" y="224" width="6" height="14" />
                <path d="M200 300 196 188q22-16 48-8l-6 120Z" />
                <path d="M270 300v-74c0-24 10-40 16-46 6 6 16 22 16 46v74Z" />
                <path d="M312 300 346 166v134Z" />
                <rect x="348" y="150" width="40" height="150" />
                <path d="M392 300V196l12-16 14 14v106Z" />
            </g>
            <g :fill="LIT" opacity="0.55">
                <rect
                    v-for="([x, y], i) in cityLights"
                    :key="`cl${i}`"
                    :x="x"
                    :y="y"
                    width="4"
                    height="5"
                />
            </g>
            <!-- The Shard, behind the offices of the south bank -->
            <path
                d="M990 300 1024 92l3-14 4 12 4-18 4 20 31 208Z"
                fill="#2a0f3b"
                stroke="#f3eef7"
                stroke-opacity="0.8"
                stroke-width="1.2"
                stroke-linejoin="round"
            />
            <path
                d="M1012 300 1029 110M1030 300V102M1048 300 1034 110"
                fill="none"
                stroke="#c9a96e"
                stroke-width="1"
                opacity="0.4"
            />
            <path
                v-for="([x, y, w], i) in shardLights"
                :key="`sl${i}`"
                :d="`M${x} ${y}h${w}`"
                :stroke="LIT"
                stroke-width="2"
                opacity="0.7"
            />
            <circle cx="1035" cy="72" r="2.2" :fill="LIT" />
            <g fill="#2a0f3b" opacity="0.7">
                <rect
                    v-for="([x, w, h], i) in southBlocks"
                    :key="`sb${i}`"
                    :x="x"
                    :y="300 - h"
                    :width="w"
                    :height="h"
                />
            </g>
            <!-- The Tower of London, on the far bank -->
            <g
                fill="#260d34"
                stroke="#c9a96e"
                stroke-width="1.4"
                stroke-linejoin="round"
            >
                <path d="M326 300v-14h132v14" />
                <path
                    d="M326 286h132"
                    stroke-dasharray="5 4"
                    stroke-width="3"
                />
                <rect x="364" y="252" width="56" height="48" />
                <rect x="358" y="244" width="12" height="56" />
                <rect x="414" y="244" width="12" height="56" />
                <path d="M358 244q6-12 12 0M414 244q6-12 12 0" />
                <path d="M364 238v-6M420 238v-6" stroke-width="1.2" />
                <rect
                    v-for="(x, i) in [376, 389, 402]"
                    :key="`tw${x}`"
                    :x="x"
                    y="262"
                    width="6"
                    height="10"
                    rx="3"
                    :fill="i === 1 ? LIT : UNLIT"
                    :fill-opacity="i === 1 ? 0.85 : 1"
                    stroke-width="0.8"
                />
            </g>
            <!-- Tower Bridge -->
            <g
                stroke="#c9a96e"
                stroke-width="1.5"
                stroke-linejoin="round"
                fill="#2a0f3b"
            >
                <rect x="446" y="262" width="20" height="38" />
                <rect x="814" y="262" width="20" height="38" />
                <path d="M446 262l10-10 10 10M814 262l10-10 10 10" />
                <rect x="446" y="275" width="388" height="6" />
                <path
                    d="M560 196Q512 262 466 262M720 196Q768 262 814 262"
                    fill="none"
                    stroke="#f3eef7"
                    stroke-opacity="0.85"
                    stroke-width="2.4"
                />
                <path
                    d="M536 225V275M512.5 245.5V275M489 258V275M744 225V275M767.5 245.5V275M791 258V275"
                    fill="none"
                    stroke-width="1"
                    opacity="0.8"
                />
                <rect x="600" y="184" width="80" height="14" />
                <path
                    d="M600 198 608 184l8 14 8-14 8 14 8-14 8 14 8-14 8 14 8-14 8 14"
                    fill="none"
                    stroke="#f3eef7"
                    stroke-opacity="0.7"
                    stroke-width="1"
                />
                <g v-for="x in bridgeTowers" :key="`bt${x}`">
                    <rect
                        :x="x - 22"
                        y="290"
                        width="44"
                        height="14"
                        fill="#1f0a2b"
                    />
                    <rect :x="x - 20" y="176" width="40" height="124" />
                    <path :d="`M${x - 12} 176 ${x} 146l12 30Z`" />
                    <path
                        :d="`M${x - 20} 176v-10h7v10M${x + 13} 176v-10h7v10`"
                    />
                    <path
                        :d="`M${x - 20} 166l3.5-8 3.5 8M${x + 13} 166l3.5-8 3.5 8`"
                    />
                    <path :d="`M${x} 146v-6`" stroke-width="1.2" />
                    <path
                        :d="`M${x - 20} 214h40M${x - 20} 252h40`"
                        stroke-width="1"
                        opacity="0.6"
                    />
                    <rect
                        v-for="(dx, i) in [-9, 3]"
                        :key="`bw${x}${dx}`"
                        :x="x + dx"
                        y="190"
                        width="6"
                        height="16"
                        rx="3"
                        :fill="(x + i) % 3 === 1 ? UNLIT : LIT"
                        :fill-opacity="(x + i) % 3 === 1 ? 1 : 0.85"
                        stroke-width="0.8"
                    />
                    <rect
                        v-for="(dx, i) in [-9, 3]"
                        :key="`bl${x}${dx}`"
                        :x="x + dx"
                        y="226"
                        width="6"
                        height="18"
                        rx="3"
                        :fill="(x + i) % 2 ? LIT : UNLIT"
                        :fill-opacity="(x + i) % 2 ? 0.85 : 1"
                        stroke-width="0.8"
                    />
                </g>
            </g>
            <!-- The Thames -->
            <rect
                y="300"
                width="1440"
                height="60"
                :fill="`url(#${uid}-thames)`"
            />
            <path
                d="M0 300.5h1440"
                stroke="#c9a96e"
                stroke-width="1"
                opacity="0.8"
            />
            <g
                stroke="#dcc28f"
                stroke-width="1.4"
                stroke-linecap="round"
                opacity="0.5"
            >
                <path d="M0 316h1440" stroke-dasharray="22 34" />
                <path d="M18 330h1440" stroke-dasharray="12 44" opacity="0.7" />
                <path d="M6 346h1440" stroke-dasharray="8 52" opacity="0.5" />
            </g>
            <g
                :stroke="LIT"
                stroke-width="2"
                stroke-linecap="round"
                opacity="0.45"
            >
                <path
                    v-for="x in bridgeTowers"
                    :key="`rf${x}`"
                    :d="`M${x} 306v46`"
                    stroke-dasharray="3 7"
                />
                <path d="M1030 306v40" stroke-dasharray="2 8" />
                <path d="M392 306v30" stroke-dasharray="2 8" />
            </g>
            <!-- HMS Belfast, moored on the south bank -->
            <g
                fill="#1f0a2b"
                stroke="#c9a96e"
                stroke-width="1.3"
                stroke-linejoin="round"
            >
                <path
                    d="M836 256 950 305M884 264l60 42M836 256l-70 55"
                    fill="none"
                    stroke-width="0.8"
                    opacity="0.6"
                />
                <path
                    d="M836 296v-42M884 296v-34M830 262h12M879 270h10"
                    fill="none"
                    stroke-width="1.2"
                />
                <rect x="812" y="296" width="76" height="16" />
                <rect x="842" y="278" width="22" height="18" />
                <path d="M822 296v-12h10v12M872 296v-10h10v10" />
                <path d="M898 312v-7h18v7M784 312v-7h18v7" />
                <path
                    d="M916 307h16M784 307h-16"
                    fill="none"
                    stroke-width="1.6"
                />
                <path d="M764 312H938l16-7-10 21H770Z" />
            </g>
            <circle
                v-for="(x, i) in portholes"
                :key="`ph${x}`"
                :cx="x"
                cy="318"
                r="1.6"
                :fill="i % 3 === 1 ? LIT : UNLIT"
            />
            <!-- A river bus heading downstream -->
            <g stroke="#c9a96e" stroke-width="1.2" stroke-linejoin="round">
                <path d="M196 340v-10h72l12 10" fill="#33164a" />
                <path d="M176 340h116l-10 10H186Z" fill="#1f0a2b" />
                <rect
                    v-for="n in 6"
                    :key="`cw${n}`"
                    :x="191 + n * 11"
                    y="332"
                    width="7"
                    height="5"
                    rx="1"
                    :fill="LIT"
                    fill-opacity="0.9"
                    stroke="none"
                />
                <path
                    d="M138 347h30M122 352h38"
                    fill="none"
                    stroke="#dcc28f"
                    opacity="0.5"
                />
            </g>
        </template>

        <template v-else-if="scene === 'hammersmith'">
            <defs>
                <linearGradient :id="`${uid}-ham`" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#1a0724" stop-opacity="0.55" />
                    <stop offset="1" stop-color="#12051a" />
                </linearGradient>
            </defs>
            <g fill="#2a0f3b" opacity="0.55">
                <rect
                    v-for="([x, w, h], i) in hamSkyline"
                    :key="i"
                    :x="x"
                    :y="296 - h"
                    :width="w"
                    :height="h"
                />
            </g>
            <!-- Georgian houses along the Malls, with the river walk in front -->
            <g fill="#260d34" stroke="#c9a96e" stroke-width="1.2">
                <g v-for="house in malls" :key="`m${house.x}`">
                    <rect
                        :x="house.x"
                        :y="296 - house.h"
                        :width="house.w"
                        :height="house.h"
                    />
                    <path
                        :d="`M${house.x - 2} ${296 - house.h}h${house.w + 4}`"
                        stroke-width="2"
                    />
                    <rect
                        v-for="(win, j) in house.windows"
                        :key="`mw${house.x}-${j}`"
                        :x="win.x"
                        :y="win.y"
                        width="8"
                        height="13"
                        :fill="win.on ? LIT : UNLIT"
                        :fill-opacity="win.on ? 0.85 : 1"
                        stroke-width="0.8"
                    />
                </g>
            </g>
            <g
                fill="#1d0a28"
                stroke="#c9a96e"
                stroke-width="1.2"
                stroke-opacity="0.7"
            >
                <g v-for="([cx, cy, r], i) in hamTrees" :key="`ht${i}`">
                    <path :d="`M${cx} 296V${cy + r - 4}`" stroke-width="2" />
                    <circle :cx="cx" :cy="cy" :r="r" />
                </g>
            </g>
            <!-- The Barnes bank: trees along the towpath -->
            <g
                fill="#173329"
                stroke="#c9a96e"
                stroke-width="1"
                stroke-opacity="0.45"
            >
                <circle
                    v-for="([cx, cy, r], i) in barnesTrees"
                    :key="`bn${i}`"
                    :cx="cx"
                    :cy="cy"
                    :r="r"
                />
            </g>
            <!-- Hammersmith Bridge, in its green and gold -->
            <g stroke="#c9a96e" stroke-width="1.5" stroke-linejoin="round">
                <rect x="360" y="250" width="24" height="46" fill="#2a0f3b" />
                <rect x="1056" y="250" width="24" height="46" fill="#2a0f3b" />
                <path
                    d="M360 250l12-10 12 10M1056 250l12-10 12 10"
                    fill="#2a0f3b"
                />
                <rect x="372" y="270" width="696" height="7" fill="#1d3b31" />
                <path
                    :d="CHAIN"
                    fill="none"
                    stroke="#dcc28f"
                    stroke-width="1.6"
                    opacity="0.5"
                    transform="translate(0 4)"
                />
                <path
                    :d="hangers"
                    fill="none"
                    stroke-width="1"
                    opacity="0.75"
                />
                <path
                    :d="CHAIN"
                    fill="none"
                    stroke="#dcc28f"
                    stroke-width="2.4"
                />
                <g v-for="cx in hamTowers" :key="`h${cx}`">
                    <rect
                        :x="cx - 30"
                        y="286"
                        width="60"
                        height="16"
                        fill="#2a0f3b"
                    />
                    <rect
                        :x="cx - 22"
                        y="176"
                        width="12"
                        height="112"
                        fill="#1d3b31"
                    />
                    <rect
                        :x="cx + 10"
                        y="176"
                        width="12"
                        height="112"
                        fill="#1d3b31"
                    />
                    <rect
                        :x="cx - 24"
                        y="176"
                        width="48"
                        height="20"
                        fill="#1d3b31"
                    />
                    <path
                        :d="`M${cx - 10} 214q10-14 20 0`"
                        fill="none"
                        stroke-width="1.2"
                    />
                    <g v-for="dx in [-18, 0, 18]" :key="`tt${cx}${dx}`">
                        <rect
                            :x="cx + dx - 5"
                            y="164"
                            width="10"
                            height="12"
                            fill="#1d3b31"
                        />
                        <path
                            :d="`M${cx + dx - 6} 164l6-9 6 9Z`"
                            fill="#c9a96e"
                            fill-opacity="0.85"
                        />
                    </g>
                    <circle
                        v-for="dx in [-28, 28]"
                        :key="`lp${cx}${dx}`"
                        :cx="cx + dx"
                        cy="265"
                        r="2.6"
                        :fill="LIT"
                        stroke="none"
                    />
                </g>
            </g>
            <!-- The Thames, with an eight rowing upstream -->
            <rect y="296" width="1440" height="64" :fill="`url(#${uid}-ham)`" />
            <path
                d="M0 296.5h1440"
                stroke="#c9a96e"
                stroke-width="1"
                opacity="0.8"
            />
            <g
                stroke="#dcc28f"
                stroke-width="1.4"
                stroke-linecap="round"
                opacity="0.45"
            >
                <path d="M0 314h1440" stroke-dasharray="20 36" />
                <path d="M30 330h1440" stroke-dasharray="10 46" opacity="0.7" />
                <path d="M12 348h1440" stroke-dasharray="8 54" opacity="0.5" />
            </g>
            <g
                :stroke="LIT"
                stroke-width="2"
                stroke-linecap="round"
                opacity="0.4"
            >
                <path
                    v-for="cx in hamTowers"
                    :key="`hr${cx}`"
                    :d="`M${cx - 28} 302v36M${cx + 28} 302v36`"
                    stroke-dasharray="3 7"
                />
            </g>
            <g stroke="#dcc28f" stroke-linecap="round">
                <path d="M424 336h136" stroke-width="2.4" />
                <path
                    v-for="x in rowers"
                    :key="`oar${x}`"
                    :d="`M${x + 2} 331l-12 15`"
                    stroke-width="1.2"
                />
                <circle
                    v-for="x in rowers"
                    :key="`rw${x}`"
                    :cx="x + 3"
                    cy="330"
                    r="2.4"
                    fill="#dcc28f"
                    stroke="none"
                />
                <circle cx="556" cy="331" r="2" fill="#dcc28f" stroke="none" />
            </g>
        </template>

        <template v-else-if="scene === 'commons'">
            <defs>
                <radialGradient :id="`${uid}-glow`" cx="0.5" cy="0.5" r="0.5">
                    <stop offset="0" :stop-color="LIT" stop-opacity="0.45" />
                    <stop offset="1" :stop-color="LIT" stop-opacity="0" />
                </radialGradient>
                <linearGradient :id="`${uid}-pond`" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#12051a" stop-opacity="0.55" />
                    <stop offset="1" stop-color="#12051a" />
                </linearGradient>
            </defs>
            <!-- Victorian houses along the far side of the common -->
            <g fill="#2a0f3b" opacity="0.75">
                <g v-for="([x, w, h], i) in edgeHouses" :key="i">
                    <rect :x="x" :y="276 - h" :width="w" :height="h" />
                    <path
                        :d="`M${x - 3} ${276 - h}l${w / 2 + 3} -14 ${w / 2 + 3} 14Z`"
                    />
                    <rect
                        :x="x + w * 0.68"
                        :y="276 - h - 18"
                        width="6"
                        height="12"
                    />
                </g>
            </g>
            <g :fill="LIT" opacity="0.7">
                <rect
                    v-for="([x, w, h], i) in edgeHouses"
                    :key="`ew${i}`"
                    :x="x + (i % 2 ? w * 0.58 : w * 0.2)"
                    :y="276 - h + 10"
                    width="7"
                    height="9"
                />
            </g>
            <!-- The railway across Wandsworth Common, with an evening train -->
            <path d="M1040 300c14-12 28-22 44-23h356v23Z" fill="#1f0a2b" />
            <g stroke="#c9a96e" stroke-width="1.5">
                <path d="M1076 277h364" stroke-width="1.2" />
                <rect
                    x="1090"
                    y="254"
                    width="300"
                    height="22"
                    rx="7"
                    fill="#33164a"
                />
                <rect
                    v-for="n in 12"
                    :key="`tw${n}`"
                    :x="1102 + (n - 1) * 24"
                    y="259"
                    width="14"
                    height="9"
                    rx="1.5"
                    :fill="n % 5 === 3 ? UNLIT : LIT"
                    fill-opacity="0.85"
                    stroke-width="0.8"
                />
            </g>
            <!-- Trees, and the grass of the common -->
            <g
                fill="#1d0a28"
                stroke="#c9a96e"
                stroke-width="1.2"
                stroke-opacity="0.7"
            >
                <circle
                    v-for="([cx, cy, r], i) in commonTrees"
                    :key="`ct${i}`"
                    :cx="cx"
                    :cy="cy"
                    :r="r"
                />
            </g>
            <path
                d="M0 302c180-10 360-12 540-6s360 8 540 2 240-6 360-4v66H0Z"
                fill="#1a0823"
            />
            <path
                d="M0 302c180-10 360-12 540-6s360 8 540 2 240-6 360-4"
                fill="none"
                stroke="#dcc28f"
                stroke-width="1.2"
                opacity="0.35"
            />
            <!-- The bandstand, lit for an evening concert -->
            <ellipse
                cx="720"
                cy="268"
                rx="130"
                ry="48"
                :fill="`url(#${uid}-glow)`"
            />
            <g stroke="#c9a96e" stroke-width="1.5" stroke-linejoin="round">
                <rect x="636" y="298" width="168" height="12" fill="#260d34" />
                <rect x="690" y="310" width="60" height="6" fill="#260d34" />
                <path
                    v-for="x in bandstandColumns"
                    :key="`bc${x}`"
                    :d="`M${x} 298V252`"
                    stroke-width="2"
                />
                <path d="M652 286h136" stroke-width="1" />
                <path
                    d="M652 292h136"
                    stroke-dasharray="2 4"
                    stroke-width="5"
                    opacity="0.6"
                />
                <path d="M626 252h188l-22-16H648Z" fill="#2a0f3b" />
                <path d="M648 236q72-40 144 0Z" fill="#2a0f3b" />
                <rect x="710" y="204" width="20" height="14" fill="#2a0f3b" />
                <path d="M706 204q14-14 28 0Z" fill="#2a0f3b" />
                <path d="M720 197v-9" stroke-width="1.2" />
                <circle cx="720" cy="186" r="2" fill="#c9a96e" stroke="none" />
                <rect
                    x="640"
                    y="252"
                    width="160"
                    height="3"
                    :fill="LIT"
                    fill-opacity="0.55"
                    stroke="none"
                />
            </g>
            <!-- The pond, and a lamplit path across the grass -->
            <ellipse
                cx="380"
                cy="342"
                rx="210"
                ry="17"
                :fill="`url(#${uid}-pond)`"
                stroke="#c9a96e"
                stroke-width="1"
                stroke-opacity="0.5"
            />
            <g
                stroke="#dcc28f"
                stroke-width="1.4"
                stroke-linecap="round"
                opacity="0.5"
            >
                <path d="M220 338h40M330 344h56M450 338h34M300 350h24" />
            </g>
            <path
                d="M610 360c120-34 300-50 830-62"
                fill="none"
                stroke="#dcc28f"
                stroke-width="1.4"
                stroke-dasharray="6 9"
                opacity="0.5"
            />
            <g v-for="[x, y] in commonLamps" :key="`lamp${x}`">
                <circle
                    :cx="x"
                    :cy="y - 30"
                    r="11"
                    :fill="LIT"
                    opacity="0.15"
                />
                <path
                    :d="`M${x} ${y}v-26`"
                    stroke="#c9a96e"
                    stroke-width="1.6"
                />
                <circle :cx="x" :cy="y - 30" r="3.5" :fill="LIT" />
            </g>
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
