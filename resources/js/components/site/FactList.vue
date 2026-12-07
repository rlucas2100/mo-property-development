<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    facts: {
        label: string;
        value: string | number | null | undefined | false;
    }[];
}>();
const shown = computed(() =>
    props.facts.filter(
        (fact) =>
            fact.value !== null &&
            fact.value !== undefined &&
            fact.value !== false &&
            fact.value !== '',
    ),
);
</script>

<template>
    <dl class="grid gap-x-8 sm:grid-cols-2">
        <div
            v-for="fact in shown"
            :key="fact.label"
            class="flex items-baseline justify-between gap-4 border-b border-border py-3"
        >
            <dt class="text-muted-foreground">{{ fact.label }}</dt>
            <dd class="text-right font-medium">{{ fact.value }}</dd>
        </div>
    </dl>
</template>
