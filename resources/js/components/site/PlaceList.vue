<script setup lang="ts">
/* Local places in words: what's nearby, how far, and links to directions. */
import type { LucideIcon } from '@lucide/vue';
import {
    Coffee,
    Dumbbell,
    GraduationCap,
    HeartPulse,
    Landmark,
    MapPin,
    Palette,
    ShoppingBag,
    TrainFront,
    Trees,
} from '@lucide/vue';
import { computed } from 'vue';
import type { Place } from '@/types';

const props = withDefaults(
    defineProps<{ places: Place[]; headingLevel?: 'h3' | 'h4' }>(),
    { headingLevel: 'h3' },
);
const emit = defineEmits<{ focus: [id: number] }>();

const icons: Record<string, LucideIcon> = {
    transport: TrainFront,
    park: Trees,
    shopping: ShoppingBag,
    food: Coffee,
    landmark: Landmark,
    culture: Palette,
    health: HeartPulse,
    sport: Dumbbell,
    education: GraduationCap,
};

const groups = computed(() => {
    const byCategory = new Map<string, { label: string; places: Place[] }>();

    for (const place of props.places) {
        const group = byCategory.get(place.category) ?? {
            label: place.categoryLabel,
            places: [],
        };
        group.places.push(place);
        byCategory.set(place.category, group);
    }

    return [...byCategory.entries()].map(([key, group]) => ({
        key,
        ...group,
        places: [...group.places].sort(
            (a, b) => (a.metres ?? 1e9) - (b.metres ?? 1e9),
        ),
    }));
});

function howFar(place: Place): string | null {
    if (place.walk && place.walk <= 30) {
        return `${place.walk} min walk${place.distance ? `, ${place.distance}` : ''}`;
    }

    return place.distance;
}
</script>

<template>
    <div class="grid gap-x-10 gap-y-8 md:grid-cols-2">
        <section v-for="group in groups" :key="group.key">
            <component
                :is="headingLevel"
                class="flex items-center gap-2 text-lg font-semibold"
            >
                <component
                    :is="icons[group.key] ?? MapPin"
                    class="size-5 text-gold-600"
                    aria-hidden="true"
                />
                {{ group.label }}
            </component>
            <ul class="mt-3 divide-y divide-border border-y border-border">
                <li
                    v-for="place in group.places"
                    :key="place.id"
                    class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 py-3"
                >
                    <div class="min-w-0">
                        <button
                            type="button"
                            class="text-left font-medium hover:text-tyrian-700 hover:underline dark:hover:text-tyrian-200"
                            @click="emit('focus', place.id)"
                        >
                            {{ place.name }}
                        </button>
                        <p
                            v-if="place.detail"
                            class="text-sm text-muted-foreground"
                        >
                            {{ place.detail }}
                        </p>
                    </div>
                    <p class="flex shrink-0 items-baseline gap-3 text-sm">
                        <span
                            v-if="howFar(place)"
                            class="text-muted-foreground"
                            >{{ howFar(place) }}</span
                        >
                        <a
                            :href="place.links.directions"
                            target="_blank"
                            rel="noopener"
                            class="font-medium text-tyrian-600 underline underline-offset-4 dark:text-tyrian-300"
                            >Directions<span class="sr-only">
                                to {{ place.name }} (opens Google Maps)</span
                            ></a
                        >
                    </p>
                </li>
            </ul>
        </section>
    </div>
</template>
