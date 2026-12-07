<script setup lang="ts">
import { useId } from 'vue';

withDefaults(
    defineProps<{
        title?: string;
        description?: string | null;
        flush?: boolean;
        tag?: 'section' | 'div';
    }>(),
    { title: undefined, description: null, flush: false, tag: 'section' },
);
const id = useId();
</script>

<template>
    <component
        :is="tag"
        :aria-labelledby="title ? id : undefined"
        class="rounded-2xl border border-border bg-card text-card-foreground"
    >
        <header
            v-if="title || $slots.actions"
            class="flex flex-wrap items-start justify-between gap-3 border-b border-border px-5 py-4 sm:px-6"
        >
            <div class="min-w-0 space-y-0.5">
                <h2
                    v-if="title"
                    :id="id"
                    class="text-lg leading-snug font-semibold"
                >
                    {{ title }}
                </h2>
                <p v-if="description" class="text-sm text-muted-foreground">
                    {{ description }}
                </p>
            </div>
            <div v-if="$slots.actions" class="flex flex-wrap gap-2">
                <slot name="actions" />
            </div>
        </header>
        <div :class="flush ? '' : 'p-5 sm:p-6'">
            <slot />
        </div>
        <footer
            v-if="$slots.footer"
            class="border-t border-border px-5 py-3 sm:px-6"
        >
            <slot name="footer" />
        </footer>
    </component>
</template>
