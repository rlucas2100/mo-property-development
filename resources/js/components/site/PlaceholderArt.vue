<script setup lang="ts">
/*
| Evening drawings of each kind of home, used until real photos are added.
| Gold lines on Tyrian purple, with a few windows lit. Also a small shop made
| into a letting office, for the page for landlords.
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

// Mansion block: three bays of bay windows under curved gables, with
// narrower windows between them. Five floors, the door in the middle bay.
const BRICK = '#45183f';
const mansionBays = [118, 200, 282];
const mansionFloors = [92, 124, 156, 188, 220];
const mansionPiers = [87, 159, 241, 313];

// The letting office: sash windows over the shop, and property cards in the
// shop window, three panes of two.
const shopWindows = [82, 120].flatMap((y, floor) =>
    [114, 185, 256].map((x, n) => ({ x, y, on: lit(floor + 2, n) })),
);
const shopCards = [109, 154, 199].flatMap((x) =>
    [198, 216].map((y) => ({ x, y })),
);

// Riverside flats seen across the Thames: six floors of tall windows over
// glass balconies, with a penthouse on top.
const riverFloors = [62, 82, 102, 122, 142, 162];
const riverPanes = Array.from({ length: 6 }, (_, n) => 208 + n * 20);
const riverDashes: [number, number, number][] = [
    // x, y, width: lit windows and lamps broken up on the water
    [210, 206, 10],
    [252, 210, 14],
    [290, 206, 8],
    [228, 216, 8],
    [270, 222, 12],
    [312, 214, 10],
    [244, 230, 6],
    [300, 236, 9],
    [56, 208, 12],
    [124, 208, 12],
    [60, 218, 7],
    [128, 220, 6],
];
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

            <!-- Edwardian mansion block: red brick, bay windows, curved gables -->
            <template v-else-if="art === 'mansion'">
                <circle cx="40" cy="204" r="19" fill="#2a0f3b" />
                <path d="M40 223v27" />
                <circle cx="362" cy="198" r="22" fill="#2a0f3b" />
                <path d="M362 220v30" />
                <rect x="149" y="68" width="20" height="20" :fill="BRICK" />
                <rect x="231" y="68" width="20" height="20" :fill="BRICK" />
                <path
                    d="M146 68h26M228 68h26M154 68v-5M164 68v-5M236 68v-5M246 68v-5"
                />
                <rect x="78" y="88" width="244" height="162" :fill="BRICK" />
                <path d="M74 88h252" stroke-width="2.4" />
                <path
                    v-for="y in [120, 152, 184, 216]"
                    :key="`s${y}`"
                    :d="`M78 ${y}h244`"
                    stroke-width="1"
                    opacity="0.45"
                />
                <template v-for="(x, p) in mansionPiers" :key="`p${x}`">
                    <rect
                        v-for="(y, f) in mansionFloors"
                        :key="`p${x}-${y}`"
                        :x="x - 5"
                        :y="y + 7"
                        width="10"
                        height="17"
                        rx="1"
                        :fill="lit(f + 2, p) ? LIT : DARK"
                        :fill-opacity="lit(f + 2, p) ? 0.85 : 1"
                        stroke-width="1.1"
                    />
                </template>
                <g v-for="(cx, b) in mansionBays" :key="`b${cx}`">
                    <path
                        :d="`M${cx - 24} 88V76q0-6 8-7h2v-7a14 14 0 0 1 28 0v7h2q8 1 8 7v12Z`"
                        :fill="BRICK"
                    />
                    <circle
                        :cx="cx"
                        cy="66"
                        r="4.5"
                        :fill="lit(b, 3) ? LIT : DARK"
                        :fill-opacity="lit(b, 3) ? 0.85 : 1"
                        stroke-width="1.1"
                    />
                    <path :d="`M${cx} 48v-6`" stroke-width="1.4" />
                    <circle
                        :cx="cx"
                        cy="40"
                        r="2"
                        fill="#c9a96e"
                        stroke="none"
                    />
                    <rect
                        :x="cx - 22"
                        y="88"
                        width="44"
                        height="162"
                        :fill="BAY"
                    />
                    <template
                        v-for="(y, f) in mansionFloors"
                        :key="`w${cx}-${y}`"
                    >
                        <template v-if="!(b === 1 && f === 4)">
                            <rect
                                :x="cx - 15"
                                :y="y + 6"
                                width="30"
                                height="19"
                                rx="1"
                                :fill="lit(f, b) ? LIT : DARK"
                                :fill-opacity="lit(f, b) ? 0.85 : 1"
                                stroke-width="1.1"
                            />
                            <path
                                :d="`M${cx - 5} ${y + 6}v19M${cx + 5} ${y + 6}v19`"
                                stroke-width="0.9"
                            />
                        </template>
                    </template>
                </g>
                <path d="M188 250v-20a12 12 0 0 1 24 0v20" :fill="DOOR" />
                <path
                    d="M188 230h24M200 230v-10M193 223l3 4M207 223l-3 4"
                    stroke-width="1.1"
                />
                <path d="M182 249h36M185 245h30" stroke-width="1.2" />
            </template>

            <!-- Flats on the Thames, seen across the water, with Tower Bridge downstream -->
            <template v-else-if="art === 'riverside'">
                <g fill="#2a0f3b" stroke="none" opacity="0.8">
                    <rect x="4" y="150" width="22" height="50" />
                    <rect x="24" y="128" width="16" height="72" />
                    <rect x="84" y="158" width="28" height="42" />
                    <path
                        d="M150 200v-56c0-12 6-20 12-24 6 4 12 12 12 24v56Z"
                    />
                    <rect x="172" y="150" width="20" height="50" />
                </g>
                <!-- Tower Bridge -->
                <path d="M44 140Q22 168 0 178M132 140Q156 168 182 180" />
                <path
                    d="M34 152v32M22 164v20M10 172v12M143 152v32M156.5 164v20M170 174v10"
                    stroke-width="1"
                    opacity="0.7"
                />
                <path d="M0 184h44M132 184h50" stroke-width="2" />
                <rect x="60" y="139" width="56" height="9" :fill="ROOF" />
                <path
                    d="M62 143.5h52"
                    stroke-dasharray="3 3"
                    stroke-width="1"
                />
                <rect x="60" y="181" width="56" height="5" :fill="ROOF" />
                <g v-for="x in [52, 124]" :key="`t${x}`">
                    <rect
                        :x="x - 12"
                        y="184"
                        width="24"
                        height="16"
                        :fill="ROOF"
                    />
                    <rect
                        :x="x - 8"
                        y="132"
                        width="16"
                        height="52"
                        :fill="BODY"
                    />
                    <path :d="`M${x - 8} 132l8-16 8 16Z`" :fill="ROOF" />
                    <path
                        :d="`M${x - 7} 132v-8M${x + 7} 132v-8`"
                        stroke-width="1.2"
                    />
                    <rect
                        :x="x - 3"
                        y="150"
                        width="6"
                        height="9"
                        :fill="LIT"
                        fill-opacity="0.85"
                        stroke-width="1"
                    />
                    <rect
                        :x="x - 3"
                        y="166"
                        width="6"
                        height="9"
                        :fill="x === 52 ? DARK : LIT"
                        :fill-opacity="x === 52 ? 1 : 0.85"
                        stroke-width="1"
                    />
                </g>
                <circle cx="184" cy="186" r="13" fill="#2a0f3b" />
                <!-- The block: glass balconies on every floor, a penthouse on top -->
                <rect x="336" y="104" width="64" height="96" :fill="ROOF" />
                <template v-for="(y, r) in [114, 134, 154, 174]" :key="`n${y}`">
                    <rect
                        v-for="(x, c) in [346, 362, 378]"
                        :key="`n${y}-${x}`"
                        :x="x"
                        :y="y"
                        width="8"
                        height="10"
                        :fill="lit(r + 4, c) ? LIT : DARK"
                        :fill-opacity="lit(r + 4, c) ? 0.85 : 1"
                        stroke-width="1"
                    />
                </template>
                <rect x="218" y="46" width="100" height="16" :fill="BODY" />
                <path d="M214 46h108" stroke-width="2" />
                <rect
                    v-for="n in 4"
                    :key="`ph${n}`"
                    :x="204 + n * 22"
                    y="50"
                    width="14"
                    height="9"
                    :fill="n === 2 ? LIT : DARK"
                    :fill-opacity="n === 2 ? 0.85 : 1"
                    stroke-width="1"
                />
                <rect x="200" y="62" width="136" height="138" :fill="BODY" />
                <template v-for="(y, f) in riverFloors" :key="`f${y}`">
                    <rect
                        v-for="(x, n) in riverPanes"
                        :key="`f${y}-${x}`"
                        :x="x"
                        :y="y + 3"
                        width="14"
                        height="12"
                        :fill="lit(f, n) ? LIT : DARK"
                        :fill-opacity="lit(f, n) ? 0.85 : 1"
                        stroke-width="1"
                    />
                    <rect
                        x="196"
                        :y="y + 13"
                        width="144"
                        height="7"
                        :fill="LIT"
                        fill-opacity="0.08"
                        stroke-width="1"
                    />
                    <path :d="`M196 ${y + 20}h144`" stroke-width="1.6" />
                </template>
                <rect
                    x="200"
                    y="183"
                    width="136"
                    height="17"
                    :fill="LIT"
                    fill-opacity="0.45"
                />
                <path
                    d="M217 183v17M234 183v17M251 183v17M268 183v17M285 183v17M302 183v17M319 183v17"
                    stroke-width="1"
                />
                <!-- The river, with the lights broken up on the water -->
                <path d="M0 200.5h400" stroke-width="1.2" />
                <rect
                    y="201"
                    width="400"
                    height="49"
                    fill="#1b0825"
                    fill-opacity="0.85"
                    stroke="none"
                />
                <path
                    v-for="([x, y, w], i) in riverDashes"
                    :key="`r${i}`"
                    :d="`M${x} ${y}h${w}`"
                    :stroke="LIT"
                    stroke-width="1.6"
                    :opacity="0.55 - (y - 206) / 80"
                />
                <path d="M66 226h84l-7 7H74Z" :fill="DOOR" />
                <path d="M80 226v-7h50l7 7" :fill="BODY" />
                <rect
                    v-for="n in 5"
                    :key="`bt${n}`"
                    :x="76 + n * 9"
                    y="220.5"
                    width="5"
                    height="3.5"
                    :fill="LIT"
                    fill-opacity="0.9"
                    stroke="none"
                />
                <path d="M42 231h18M34 235h22" stroke-width="1" opacity="0.5" />
                <!-- The embankment on this side: railings and two old lamps -->
                <path d="M0 243h400" stroke-width="1" opacity="0.7" />
                <path
                    v-for="n in 20"
                    :key="`rl${n}`"
                    :d="`M${n * 20 - 10} 243v7`"
                    stroke-width="1"
                    opacity="0.7"
                />
                <g v-for="x in [26, 374]" :key="`l${x}`">
                    <path :d="`M${x} 250v-38`" stroke-width="2.2" />
                    <path :d="`M${x - 5} 250h10`" stroke-width="1.6" />
                    <rect
                        :x="x - 5"
                        y="200"
                        width="10"
                        height="12"
                        :fill="LIT"
                        fill-opacity="0.85"
                        stroke-width="1.2"
                    />
                    <path
                        :d="`M${x - 7} 200h14M${x - 4} 200l4-5 4 5`"
                        stroke-width="1.2"
                    />
                </g>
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

            <!-- A small shop on the high street, now a letting office: cards in the window -->
            <template v-else-if="art === 'shopfront'">
                <!-- The shops either side, closed for the evening -->
                <rect x="10" y="100" width="80" height="150" :fill="ROOF" />
                <path d="M6 100h84" stroke-width="2" />
                <rect x="26" y="118" width="18" height="26" :fill="DARK" />
                <rect
                    x="58"
                    y="118"
                    width="18"
                    height="26"
                    :fill="LIT"
                    fill-opacity="0.75"
                />
                <path d="M10 180h80" stroke-width="2" />
                <rect x="18" y="192" width="64" height="44" :fill="DARK" />
                <rect x="310" y="86" width="84" height="164" :fill="ROOF" />
                <path d="M310 86h88" stroke-width="2" />
                <rect x="326" y="104" width="18" height="26" :fill="DARK" />
                <rect x="360" y="104" width="18" height="26" :fill="DARK" />
                <path d="M310 176h84" stroke-width="2" />
                <rect x="318" y="190" width="68" height="46" :fill="DARK" />

                <!-- The office: two floors of flats over the shop -->
                <rect x="90" y="62" width="220" height="188" :fill="BODY" />
                <path d="M84 62h232" stroke-width="2.4" />
                <path d="M90 70h220" stroke-width="1" opacity="0.5" />
                <template v-for="(w, i) in shopWindows" :key="`w${i}`">
                    <rect
                        :x="w.x"
                        :y="w.y"
                        width="30"
                        height="28"
                        :fill="w.on ? LIT : DARK"
                        :fill-opacity="w.on ? 0.85 : 1"
                    />
                    <path
                        :d="`M${w.x} ${w.y + 14}h30M${w.x - 3} ${w.y + 28}h36`"
                        stroke-width="1.2"
                    />
                </template>

                <!-- The sign over the shop, with a house in the middle -->
                <path d="M82 158h236" stroke-width="2.6" />
                <rect x="96" y="162" width="208" height="22" :fill="ROOF" />
                <path
                    d="M124 173h56M220 173h56"
                    stroke-width="2.4"
                    opacity="0.9"
                />
                <path d="M191 179v-8l9-6.5 9 6.5v8Z" :fill="LIT" />
                <rect x="88" y="158" width="8" height="28" :fill="ROOF" />
                <rect x="304" y="158" width="8" height="28" :fill="ROOF" />
                <path d="M90 186v64M98 186v64M302 186v64M310 186v64" />

                <!-- The shop window, lit, with homes to let on cards -->
                <rect
                    x="104"
                    y="192"
                    width="136"
                    height="44"
                    :fill="LIT"
                    fill-opacity="0.3"
                />
                <template v-for="(c, i) in shopCards" :key="`c${i}`">
                    <rect
                        :x="c.x"
                        :y="c.y"
                        width="35"
                        height="14"
                        :fill="LIT"
                        fill-opacity="0.92"
                        stroke-width="1"
                    />
                    <path
                        :d="`M${c.x + 6} ${c.y + 11}v-4.5l4.5-3.5 4.5 3.5v4.5ZM${c.x + 20} ${c.y + 5}h10M${c.x + 20} ${c.y + 9}h7`"
                        :stroke="DARK"
                        stroke-width="1.1"
                    />
                </template>
                <path d="M149.3 192v44M194.7 192v44" stroke-width="1.4" />
                <rect x="104" y="236" width="136" height="14" :fill="ROOF" />
                <rect
                    x="110"
                    y="240"
                    width="124"
                    height="6"
                    stroke-width="1"
                    opacity="0.6"
                />

                <!-- The door, with a fanlight -->
                <rect x="254" y="190" width="36" height="60" :fill="DOOR" />
                <rect
                    x="254"
                    y="190"
                    width="36"
                    height="10"
                    :fill="LIT"
                    fill-opacity="0.7"
                />
                <rect
                    x="261"
                    y="207"
                    width="22"
                    height="20"
                    :fill="LIT"
                    fill-opacity="0.5"
                    stroke-width="1.1"
                />
                <circle cx="284" cy="234" r="1.6" :fill="LIT" stroke="none" />

                <!-- A hanging sign with a key, and a street lamp -->
                <path d="M90 140H66M74 140v6M84 140v6" stroke-width="1.4" />
                <rect x="62" y="146" width="28" height="20" :fill="ROOF" />
                <circle cx="70" cy="156" r="3.5" />
                <path
                    d="M73.5 156h10M80 156v3M83.5 156v2.5"
                    stroke-width="1.3"
                />
                <path d="M356 250V148" stroke-width="2.2" />
                <path d="M350 250h12" stroke-width="2.4" />
                <path
                    d="M348 148h16l-3-13h-10Z"
                    :fill="LIT"
                    fill-opacity="0.85"
                />
                <path d="M351 135l5-5 5 5" />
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
