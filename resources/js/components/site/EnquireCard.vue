<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Phone } from '@lucide/vue';
import { computed } from 'vue';
import AvailabilityBadge from '@/components/site/AvailabilityBadge.vue';
import { Button } from '@/components/ui/button';
import { telUrl } from '@/lib/contact';
import type { Availability } from '@/types';

const props = withDefaults(
    defineProps<{
        price: string | null;
        per?: string | null;
        availability: Availability;
        /* "extra" means the bills are paid on top of the rent. Leave it out for short stays. */
        bills?: 'included' | 'extra' | null;
        /* Another way to stay, like short stays at a home also rented by the month. */
        also?: string | null;
        notes?: (string | null)[];
        primary: { label: string; href: string };
        secondary?: { label: string; href: string } | null;
    }>(),
    { per: null, bills: null, also: null, notes: () => [], secondary: null },
);
const page = usePage();
const phone = computed(() => page.props.site?.phone);
const phoneUrl = computed(() => telUrl(phone.value));
const lines = computed(() => props.notes.filter(Boolean) as string[]);
</script>

<template>
    <aside
        class="rounded-2xl border border-border bg-card p-6 shadow-[0_18px_50px_-30px_rgb(42_14_58/0.45)]"
        aria-label="Rent and booking"
    >
        <p v-if="price" class="flex flex-wrap items-baseline gap-x-2">
            <span
                class="font-display text-[2.6rem] leading-none font-semibold text-tyrian-800 [font-variant-numeric:lining-nums] dark:text-white"
                >{{ price }}</span
            >
            <span class="text-muted-foreground">{{ per }}</span>
        </p>
        <p v-if="bills === 'included'" class="mt-1 font-medium text-good">
            Bills included
        </p>
        <p v-else-if="bills === 'extra'" class="mt-1 font-medium">
            Bills not included
        </p>
        <p
            v-if="also"
            class="mt-3 border-t border-border pt-3 font-medium text-tyrian-700 dark:text-tyrian-200"
        >
            {{ also }}
        </p>
        <AvailabilityBadge :availability="availability" class="mt-4" />
        <ul
            v-if="lines.length"
            class="mt-4 space-y-1.5 text-[0.95rem] text-muted-foreground"
        >
            <li v-for="line in lines" :key="line">{{ line }}</li>
        </ul>
        <div class="mt-6 grid gap-2">
            <Button as-child class="min-h-12 text-base">
                <Link :href="primary.href">{{ primary.label }}</Link>
            </Button>
            <Button
                v-if="secondary"
                as-child
                variant="outline"
                class="min-h-12 text-base"
            >
                <Link :href="secondary.href">{{ secondary.label }}</Link>
            </Button>
        </div>
        <p
            v-if="phoneUrl"
            class="mt-5 border-t border-border pt-4 text-[0.95rem]"
        >
            Rather talk?
            <a
                :href="phoneUrl"
                class="inline-flex items-center gap-1.5 font-medium text-tyrian-600 underline underline-offset-4 dark:text-tyrian-300"
                ><Phone class="size-4" aria-hidden="true" />{{ phone }}</a
            >
        </p>
        <p class="mt-3 text-sm text-muted-foreground">
            We usually reply within a day.
        </p>
    </aside>
</template>
