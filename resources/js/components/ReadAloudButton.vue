<script setup lang="ts">
import { Square, Volume2 } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { useReadAloud } from '@/composables/useReadAloud';

withDefaults(
    defineProps<{ text: string; label?: string; compact?: boolean }>(),
    { label: 'Read aloud', compact: false },
);
const { supported, speaking, toggle } = useReadAloud();
</script>

<template>
    <Button
        v-if="supported"
        type="button"
        variant="outline"
        :size="compact ? 'icon' : 'sm'"
        class="min-h-9 gap-1.5"
        :aria-pressed="speaking"
        :aria-label="compact ? (speaking ? 'Stop reading' : label) : undefined"
        @click="toggle(text)"
    >
        <Square v-if="speaking" class="size-4" aria-hidden="true" />
        <Volume2 v-else class="size-4" aria-hidden="true" />
        <span v-if="!compact">{{ speaking ? 'Stop reading' : label }}</span>
    </Button>
</template>
