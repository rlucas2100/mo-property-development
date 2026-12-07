<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AvailabilityBadge from '@/components/site/AvailabilityBadge.vue';
import HomeImage from '@/components/site/HomeImage.vue';
import type { ArtKind, RoomCard } from '@/types';

withDefaults(
    defineProps<{
        room: RoomCard;
        art?: ArtKind | null;
        homeName?: string | null;
        headingLevel?: 'h2' | 'h3' | 'h4';
    }>(),
    { art: null, homeName: null, headingLevel: 'h3' },
);
</script>

<template>
    <article
        class="group relative flex gap-4 rounded-2xl border border-border bg-card p-3 transition-colors hover:border-tyrian-300 sm:p-4"
    >
        <div
            class="relative aspect-square w-24 shrink-0 overflow-hidden rounded-xl bg-tyrian-900 sm:w-32"
        >
            <HomeImage :image="room.image" :art="art" sizes="128px" />
        </div>
        <div class="flex min-w-0 flex-1 flex-col">
            <p v-if="homeName" class="text-sm text-muted-foreground">
                {{ homeName }}
            </p>
            <component
                :is="headingLevel"
                class="text-lg leading-snug font-semibold"
            >
                <Link
                    :href="room.url"
                    class="after:absolute after:inset-0 after:content-[''] hover:underline"
                    >{{ room.name }}</Link
                >
            </component>
            <p class="text-sm text-muted-foreground">
                {{ room.type
                }}<template v-if="room.size"
                    >, about {{ room.size }} square metres</template
                >
            </p>
            <div
                class="mt-auto flex flex-wrap items-center justify-between gap-2 pt-2"
            >
                <p>
                    <span
                        class="font-semibold text-tyrian-800 dark:text-white"
                        >{{ room.rentLabel }}</span
                    >
                    <span class="text-sm text-muted-foreground"> a month</span>
                    <span
                        v-if="room.billsIncluded"
                        class="text-sm text-muted-foreground"
                        >, bills included</span
                    >
                    <span v-else class="text-sm text-muted-foreground"
                        >, plus bills</span
                    >
                </p>
                <AvailabilityBadge :availability="room.availability" />
            </div>
        </div>
    </article>
</template>
