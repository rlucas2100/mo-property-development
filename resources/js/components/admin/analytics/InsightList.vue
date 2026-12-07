<script setup lang="ts">
/* The plain-English sentences about the figures, each marked as good news, worth a look, or just so you know. */
import { CircleAlert, CircleCheck, Info } from '@lucide/vue';
import type { Insight } from '@/types/analytics';

defineProps<{ insights: Insight[] }>();
</script>

<template>
    <ul class="space-y-3 text-[1.05rem]">
        <li v-for="(insight, i) in insights" :key="i" class="flex gap-3">
            <CircleCheck
                v-if="insight.tone === 'good'"
                class="mt-0.5 size-5 shrink-0 text-good"
                aria-hidden="true"
            />
            <CircleAlert
                v-else-if="insight.tone === 'attention'"
                class="mt-0.5 size-5 shrink-0 text-warn"
                aria-hidden="true"
            />
            <Info
                v-else
                class="mt-0.5 size-5 shrink-0 text-muted-foreground"
                aria-hidden="true"
            />
            <span>
                <span v-if="insight.tone === 'good'" class="sr-only"
                    >Good news:
                </span>
                <span v-else-if="insight.tone === 'attention'" class="sr-only"
                    >Worth a look:
                </span>
                {{ insight.text }}
            </span>
        </li>
    </ul>
</template>
