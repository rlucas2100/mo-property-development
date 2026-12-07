<script setup lang="ts">
import { computed } from 'vue';
import type { Tone } from '@/lib/ui';
import { toneClass, toneFor } from '@/lib/ui';

const props = defineProps<{
    label: string;
    status?: string | null;
    tone?: Tone;
}>();
const classes = computed(() => toneClass[props.tone ?? toneFor(props.status)]);
</script>

<template>
    <span
        class="inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-sm leading-6 font-medium whitespace-nowrap"
        :class="classes"
        >{{ label }}</span
    >
</template>
