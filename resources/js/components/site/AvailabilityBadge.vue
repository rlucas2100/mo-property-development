<script setup lang="ts">
import type { Availability } from '@/types';

defineProps<{ availability: Availability; onImage?: boolean }>();

const dots: Record<Availability['state'], string> = {
    available: 'bg-emerald-500',
    soon: 'bg-amber-400',
    let: 'bg-zinc-400',
    stay: 'bg-gold-400',
};
</script>

<template>
    <span
        class="inline-flex items-center gap-2 rounded-full px-3 py-1 text-sm font-medium"
        :class="
            onImage
                ? 'bg-white/95 text-ink shadow-sm'
                : 'bg-muted text-foreground'
        "
    >
        <span
            class="size-2.5 rounded-full"
            :class="dots[availability.state]"
            aria-hidden="true"
        />
        {{ availability.label }}
    </span>
</template>
