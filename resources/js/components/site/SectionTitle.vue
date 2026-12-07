<script setup lang="ts">
withDefaults(defineProps<{ id: string; level?: 'h2' | 'h3' }>(), {
    level: 'h2',
});
</script>

<template>
    <component
        :is="level"
        :id="id"
        class="font-display text-[2rem] leading-tight font-semibold text-tyrian-800 dark:text-white"
    >
        <slot />
    </component>
</template>
