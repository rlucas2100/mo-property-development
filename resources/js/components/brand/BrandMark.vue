<script setup lang="ts">
/* The fanlight over a London front door: the Tyrian Homes mark. */
withDefaults(defineProps<{ tile?: boolean; title?: string }>(), {
    tile: false,
    title: undefined,
});
</script>

<template>
    <svg
        viewBox="0 0 64 64"
        :role="title ? 'img' : undefined"
        :aria-hidden="title ? undefined : 'true'"
        :aria-label="title"
        focusable="false"
    >
        <rect v-if="tile" width="64" height="64" rx="14" fill="#3B1550" />
        <g
            transform="translate(0 -2.5)"
            fill="none"
            :stroke="tile ? '#C9A96E' : 'currentColor'"
            stroke-width="2.8"
            stroke-linecap="round"
            stroke-linejoin="round"
        >
            <path d="M20 51V32a12 12 0 0 1 24 0v19" />
            <path d="M20 32h24" />
            <path d="M28 32a4 4 0 0 1 8 0" />
            <path
                d="M35.5 30l6.9-4M34 28.5l4-6.9M32 28v-8M30 28.5l-4-6.9M28.5 30l-6.9-4"
            />
            <path d="M15 51h34" />
        </g>
    </svg>
</template>
