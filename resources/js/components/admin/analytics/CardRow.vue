<script setup lang="ts">
/* A row of headline figures, each compared with the same length of time before. */
import StatCard from '@/components/admin/StatCard.vue';
import { formatCard, goodWhen } from '@/lib/analytics';
import type { AnalyticsCard } from '@/types/analytics';

withDefaults(
    defineProps<{
        cards: AnalyticsCard[];
        comparedWith: string;
        columns?: 3 | 4;
    }>(),
    { columns: 3 },
);
</script>

<template>
    <div
        class="grid gap-4 sm:grid-cols-2"
        :class="columns === 4 ? 'xl:grid-cols-4' : 'xl:grid-cols-3'"
    >
        <StatCard
            v-for="card in cards"
            :key="card.key"
            :label="card.label"
            :value="formatCard(card.value, card.format)"
            :hint="card.hint"
            :change="card.change"
            :good-when="goodWhen(card)"
            :compared-with="comparedWith"
        />
    </div>
</template>
