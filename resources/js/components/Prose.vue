<script setup lang="ts">
/* Text typed by people, shown as tidy paragraphs (never as HTML). */
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{ text: string | null | undefined; size?: 'base' | 'lg' }>(),
    { size: 'base' },
);
const paragraphs = computed(() =>
    (props.text ?? '')
        .replace(/\r\n/g, '\n')
        .split(/\n{2,}/)
        .map((part) => part.trim())
        .filter(Boolean)
        .map((part) => part.split('\n')),
);
</script>

<template>
    <div class="readable" :class="size === 'lg' ? 'text-lg' : ''">
        <p v-for="(lines, index) in paragraphs" :key="index">
            <template v-for="(line, i) in lines" :key="i"
                ><br v-if="i > 0" />{{ line }}</template
            >
        </p>
    </div>
</template>
