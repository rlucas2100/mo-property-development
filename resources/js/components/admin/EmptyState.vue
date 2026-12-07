<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';

defineProps<{
    title: string;
    description?: string | null;
    icon?: LucideIcon;
}>();
</script>

<template>
    <div
        class="flex flex-col items-start gap-2 rounded-xl border border-dashed border-border px-6 py-10 sm:items-center sm:text-center"
    >
        <component
            :is="icon"
            v-if="icon"
            class="mb-1 size-8 text-tyrian-400"
            aria-hidden="true"
        />
        <h3 class="text-lg font-semibold">{{ title }}</h3>
        <p v-if="description" class="max-w-md text-muted-foreground">
            {{ description }}
        </p>
        <div v-if="$slots.default" class="mt-2"><slot /></div>
    </div>
</template>
